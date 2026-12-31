<?php

namespace App\Support;

use ZipArchive;

/**
 * Unduhan Excel (.xlsx) berbentuk laporan, desainnya disamakan dengan hasil cetak PDF:
 * kop surat resmi (logo + nama instansi + alamat) dengan garis ganda, judul laporan,
 * keterangan periode, tabel berjudul kolom abu-abu dengan garis hitam, label berwarna
 * untuk Grading dan Status, serta blok tanda tangan di bawah tabel.
 *
 * Pengaturan cetak: A4, margin sempit, lebar muat satu halaman, huruf 9 pt, judul kolom
 * diulang di setiap halaman, dan nomor halaman di kaki halaman. Tabel pendek otomatis
 * dimuat dalam satu halaman penuh (kop + tabel + tanda tangan); tabel panjang mengalir
 * ke halaman berikutnya dengan judul kolom yang diulang. Tabel dengan banyak kolom
 * dicetak landscape, tabel sempit dicetak portrait agar lebih banyak baris yang muat.
 *
 * Tanpa paket tambahan (memakai ZipArchive bawaan PHP). Bila ZipArchive tidak aktif,
 * otomatis turun ke CSV.
 */
class XlsxExport
{
    private const HEAD = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";

    // Nomor gaya sel (urutan harus sama dengan <cellXfs> di STYLES)
    private const G_JUDUL_KOLOM  = 1;
    private const G_ISI          = 2;
    private const G_ISI_TENGAH   = 3;
    private const G_NOMOR_TIKET  = 4;
    private const G_KOP_INSTANSI = 5;
    private const G_KOP_DINAS    = 6;
    private const G_KOP_SATKER   = 7;
    private const G_KOP_ALAMAT   = 8;
    private const G_KOP_GARIS    = 9;   // baris alamat terakhir + garis tebal di bawahnya
    private const G_GARIS_TIPIS  = 10;
    private const G_JUDUL_LAP    = 11;
    private const G_KETERANGAN   = 12;
    private const G_TTD          = 13;
    private const G_TTD_NAMA     = 14;

    /** Label berwarna (mirip lencana di cetakan PDF) */
    private const LENCANA = [
        'Merah'           => 15,
        'Kuning'          => 16,
        'Hijau'           => 17,
        'Diterima'        => 18,
        'Dikoordinasikan' => 16,
        'Selesai'         => 17,
        'Belum digrading' => 19,
        'Terlambat'       => 15,
        'Tepat Waktu'     => 17,
        'Dalam Batas Waktu' => 18,
        'Belum Digrading' => 19,
    ];

    private const KOP_BARIS = [
        ['PEMERINTAH KABUPATEN HULU SUNGAI TENGAH', self::G_KOP_INSTANSI, 16],
        ['DINAS KESEHATAN', self::G_KOP_DINAS, 17],
        ['UPT RSUD H. DAMANHURI BARABAI', self::G_KOP_SATKER, 21],
        ['Jalan Murakata Nomor 4 Barabai Barat, Hulu Sungai Tengah, Kalimantan Selatan 71314', self::G_KOP_ALAMAT, 12],
        ['Telepon: 08115008080 · Laman: www.rshdbarabai.com · Pos-el: rshd@hstkab.go.id', self::G_KOP_GARIS, 13],
    ];

    /** Batas jumlah baris data agar kop + tabel + tanda tangan dimuat satu halaman penuh */
    private const MAKS_BARIS_SATU_HALAMAN_LANDSCAPE = 18;
    private const MAKS_BARIS_SATU_HALAMAN_PORTRAIT  = 34;

    private const CT_DASAR = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Default Extension="png" ContentType="image/png"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
        . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
        . '%DRAWING%'
        . '</Types>';

    private const RELS = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>';

    private const WBRELS = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>';

    private const STYLES = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<fonts count="16">'
        . '<font><sz val="10"/><name val="Calibri"/></font>'                                                   // 0 biasa
        . '<font><b/><sz val="9"/><color rgb="FF000000"/><name val="Calibri"/></font>'                          // 1 judul kolom
        . '<font><sz val="9"/><color rgb="FF000000"/><name val="Calibri"/></font>'                              // 2 isi tabel
        . '<font><b/><sz val="9"/><color rgb="FF1F2F5A"/><name val="Consolas"/></font>'                         // 3 nomor tiket
        . '<font><b/><sz val="11"/><color rgb="FF000000"/><name val="Calibri"/></font>'                         // 4 kop instansi
        . '<font><b/><sz val="12"/><color rgb="FF000000"/><name val="Calibri"/></font>'                         // 5 kop dinas
        . '<font><b/><sz val="14"/><color rgb="FF000000"/><name val="Calibri"/></font>'                         // 6 kop satker
        . '<font><sz val="8"/><color rgb="FF1F2937"/><name val="Calibri"/></font>'                              // 7 alamat
        . '<font><b/><u/><sz val="12"/><color rgb="FF000000"/><name val="Calibri"/></font>'                     // 8 judul laporan
        . '<font><sz val="9"/><color rgb="FF000000"/><name val="Calibri"/></font>'                              // 9 keterangan
        . '<font><sz val="10"/><color rgb="FF000000"/><name val="Calibri"/></font>'                             // 10 tanda tangan
        . '<font><b/><u/><sz val="10"/><color rgb="FF000000"/><name val="Calibri"/></font>'                     // 11 nama penandatangan
        . '<font><b/><sz val="9"/><color rgb="FFB91C1C"/><name val="Calibri"/></font>'                          // 12 merah
        . '<font><b/><sz val="9"/><color rgb="FFB45309"/><name val="Calibri"/></font>'                          // 13 kuning
        . '<font><b/><sz val="9"/><color rgb="FF15803D"/><name val="Calibri"/></font>'                          // 14 hijau
        . '<font><b/><sz val="9"/><color rgb="FF1D4ED8"/><name val="Calibri"/></font>'                          // 15 biru
        . '</fonts>'
        . '<fills count="7">'
        . '<fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFF1F5F9"/><bgColor indexed="64"/></patternFill></fill>'  // 2 abu-abu
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFFEE2E2"/><bgColor indexed="64"/></patternFill></fill>'  // 3 merah muda
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFFEF3C7"/><bgColor indexed="64"/></patternFill></fill>'  // 4 kuning muda
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFDCFCE7"/><bgColor indexed="64"/></patternFill></fill>'  // 5 hijau muda
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFDBEAFE"/><bgColor indexed="64"/></patternFill></fill>'  // 6 biru muda
        . '</fills>'
        . '<borders count="4">'
        . '<border><left/><right/><top/><bottom/><diagonal/></border>'
        . '<border><left style="thin"><color rgb="FF000000"/></left><right style="thin"><color rgb="FF000000"/></right><top style="thin"><color rgb="FF000000"/></top><bottom style="thin"><color rgb="FF000000"/></bottom><diagonal/></border>'
        . '<border><left/><right/><top/><bottom style="medium"><color rgb="FF000000"/></bottom><diagonal/></border>'
        . '<border><left/><right/><top/><bottom style="thin"><color rgb="FF000000"/></bottom><diagonal/></border>'
        . '</borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="20">'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'                                                                                                                                                     // 0
        . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'            // 1 judul kolom
        . '<xf numFmtId="0" fontId="2" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>'                                          // 2 isi
        . '<xf numFmtId="0" fontId="2" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="top" wrapText="1"/></xf>'                    // 3 isi tengah
        . '<xf numFmtId="0" fontId="3" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment vertical="top"/></xf>'                                                    // 4 nomor tiket
        . '<xf numFmtId="0" fontId="4" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'                                              // 5
        . '<xf numFmtId="0" fontId="5" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'                                              // 6
        . '<xf numFmtId="0" fontId="6" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'                                              // 7
        . '<xf numFmtId="0" fontId="7" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'                                              // 8
        . '<xf numFmtId="0" fontId="7" fillId="0" borderId="2" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'                             // 9
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="3" xfId="0" applyBorder="1"/>'                                                                                                                      // 10
        . '<xf numFmtId="0" fontId="8" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'                                              // 11
        . '<xf numFmtId="0" fontId="9" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'                                              // 12
        . '<xf numFmtId="0" fontId="10" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'                                             // 13
        . '<xf numFmtId="0" fontId="11" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'                                             // 14
        . '<xf numFmtId="0" fontId="12" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="top"/></xf>'                  // 15 merah
        . '<xf numFmtId="0" fontId="13" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="top"/></xf>'                  // 16 kuning
        . '<xf numFmtId="0" fontId="14" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="top"/></xf>'                  // 17 hijau
        . '<xf numFmtId="0" fontId="15" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="top"/></xf>'                  // 18 biru
        . '<xf numFmtId="0" fontId="2" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="top"/></xf>'                   // 19 abu
        . '</cellXfs>'
        . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';

    /**
     * @param  array<int, string>  $header  judul kolom
     * @param  iterable<array<int, mixed>>  $baris  isi tabel (angka disimpan sebagai angka, lainnya sebagai teks)
     * @param  array{judul:string, keterangan?:string, oleh?:string, tanggal?:string}|null  $kop
     *         bila diisi, lembar kerja diawali kop surat + judul laporan dan diakhiri tanda tangan
     */
    public static function unduh(string $namaFile, array $header, iterable $baris, ?array $kop = null)
    {
        if (! class_exists(ZipArchive::class)) {
            return CsvExport::unduh(preg_replace('/\.xlsx$/i', '.csv', $namaFile), $header, $baris);
        }

        $berkasZip = self::bangun($header, $baris, $kop);

        return response()->download($berkasZip, $namaFile, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /** Membuat berkas .xlsx sementara dan mengembalikan lokasinya. */
    public static function bangun(array $header, iterable $baris, ?array $kop = null): string
    {
        $jumlahKolom = count($header);
        $akhir       = self::kolom(max(0, $jumlahKolom - 1));
        $lebar       = array_map(fn ($h) => self::lebarTeks((string) $h) + 1, $header);

        // Baris judul kolom: baris 1 (tanpa kop) atau baris 10 (dengan kop)
        $barisJudul = $kop ? 10 : 1;

        // 1) Isi tabel ditulis ke berkas sementara (hemat memori untuk data besar)
        $berkasData = tempnam(sys_get_temp_dir(), 'xlsd');
        $out = fopen($berkasData, 'w');
        $adaBagian = false;
        $n = $barisJudul;
        foreach ($baris as $b) {
            $n++;
            // Baris penanda tabel baru: judul tabel + judul kolomnya sendiri
            if (isset($b['bagian'])) {
                $n++; // satu baris kosong sebagai jarak
                fwrite($out, '<row r="' . $n . '">' . self::sel('A' . $n, self::G_TTD_NAMA, $b['bagian']) . '</row>');
                $n++;
                fwrite($out, '<row r="' . $n . '" ht="24" customHeight="1">');
                foreach (array_values($b['header']) as $i => $h) {
                    fwrite($out, self::sel(self::kolom($i) . $n, self::G_JUDUL_KOLOM, (string) $h));
                }
                fwrite($out, '</row>');
                $adaBagian = true;
                continue;
            }
            fwrite($out, '<row r="' . $n . '">');
            foreach (array_values($b) as $i => $v) {
                if ($i >= $jumlahKolom) {
                    break;
                }
                $v = $v ?? '';
                $lebar[$i] = max($lebar[$i], self::lebarTeks((string) $v));
                fwrite($out, self::sel(self::kolom($i) . $n, self::gayaIsi($v), $v));
            }
            fwrite($out, '</row>');
        }
        fclose($out);
        $barisAkhirData = $n;
        $jumlahBaris    = $n - $barisJudul;

        // 2) Judul kolom + lebar kolom
        $judul = '';
        foreach (array_values($header) as $i => $h) {
            $judul .= self::sel(self::kolom($i) . $barisJudul, self::G_JUDUL_KOLOM, (string) $h);
        }
        $kolomXml = '';
        foreach ($lebar as $i => $w) {
            $kolomXml .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . min(48, max(7, $w + 2)) . '" customWidth="1"/>';
        }

        // 3) Kop surat (di atas tabel) dan tanda tangan (di bawah tabel)
        $atas   = '';
        $bawah  = '';
        $gabung = [];
        $logo   = null;
        if ($kop) {
            [$atas, $gabung] = self::bangunKop($kop, $jumlahKolom);
            [$bawah, $gabungTtd] = self::bangunTtd($kop, $barisAkhirData + 2, $jumlahKolom);
            $gabung = array_merge($gabung, $gabungTtd);

            if (function_exists('public_path')) {
                foreach (['images/logo-hst-kecil.png', 'images/logo-hst.png'] as $f) {
                    $berkasLogo = public_path($f);
                    if (is_file($berkasLogo) && ($ukuran = @getimagesize($berkasLogo))) {
                        $logo = ['berkas' => $berkasLogo, 'lebar' => $ukuran[0], 'tinggi' => $ukuran[1]];
                        break;
                    }
                }
            }
        }

        // 4) Pengaturan halaman: landscape untuk tabel lebar, portrait untuk tabel sempit;
        //    tabel pendek dipaksa satu halaman penuh
        $landscape    = $jumlahKolom >= 7;
        $maksSatu     = $landscape ? self::MAKS_BARIS_SATU_HALAMAN_LANDSCAPE : self::MAKS_BARIS_SATU_HALAMAN_PORTRAIT;
        $tinggiHalaman = ($kop && $jumlahBaris <= $maksSatu) ? 1 : 0;

        // 5) Rakit lembar kerja
        $berkasSheet = tempnam(sys_get_temp_dir(), 'xlss');
        $s = fopen($berkasSheet, 'w');
        $paneBeku = $kop
            ? ''  // dengan kop, judul kolom tidak dibekukan (kop terlalu tinggi); judul kolom tetap diulang saat dicetak
            : '<pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/><selection pane="bottomLeft"/>';
        fwrite($s, self::HEAD . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>'
            . '<sheetViews><sheetView showGridLines="0" workbookViewId="0">' . $paneBeku . '</sheetView></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="13"/><cols>' . $kolomXml . '</cols><sheetData>'
            . $atas
            . '<row r="' . $barisJudul . '" ht="24" customHeight="1">' . $judul . '</row>');
        $in = fopen($berkasData, 'r');
        stream_copy_to_stream($in, $s);
        fclose($in);
        fwrite($s, $bawah . '</sheetData>');
        if (! $adaBagian) {
            fwrite($s, '<autoFilter ref="A' . $barisJudul . ':' . $akhir . $barisAkhirData . '"/>');
        }
        if ($gabung) {
            fwrite($s, '<mergeCells count="' . count($gabung) . '">');
            foreach ($gabung as $g) {
                fwrite($s, '<mergeCell ref="' . $g . '"/>');
            }
            fwrite($s, '</mergeCells>');
        }
        fwrite($s, '<printOptions horizontalCentered="1"/>'
            . '<pageMargins left="0.4" right="0.4" top="0.5" bottom="0.55" header="0.3" footer="0.3"/>'
            . '<pageSetup paperSize="9" orientation="' . ($landscape ? 'landscape' : 'portrait') . '" fitToWidth="1" fitToHeight="' . $tinggiHalaman . '"/>'
            . '<headerFooter><oddFooter>&amp;C&amp;8Halaman &amp;P dari &amp;N</oddFooter></headerFooter>');
        if ($logo) {
            fwrite($s, '<drawing r:id="rId1"/>');
        }
        fwrite($s, '</worksheet>');
        fclose($s);

        // 6) Nama lembar + judul kolom yang diulang di setiap halaman cetak
        $wb = self::HEAD . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="Rekap" sheetId="1" r:id="rId1"/></sheets>'
            . '<definedNames>'
            . ($adaBagian ? '' : '<definedName name="_xlnm._FilterDatabase" localSheetId="0" hidden="1">Rekap!$A$' . $barisJudul . ':$' . $akhir . '$' . $barisAkhirData . '</definedName>')
            . '<definedName name="_xlnm.Print_Titles" localSheetId="0">Rekap!$' . $barisJudul . ':$' . $barisJudul . '</definedName>'
            . '</definedNames></workbook>';

        // 7) Bungkus menjadi berkas .xlsx
        $berkasZip = tempnam(sys_get_temp_dir(), 'xlsz');
        $zip = new ZipArchive();
        $zip->open($berkasZip, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', str_replace('%DRAWING%', $logo
            ? '<Override PartName="/xl/drawings/drawing1.xml" ContentType="application/vnd.openxmlformats-officedocument.drawing+xml"/>' : '', self::CT_DASAR));
        $zip->addFromString('_rels/.rels', self::RELS);
        $zip->addFromString('xl/workbook.xml', $wb);
        $zip->addFromString('xl/_rels/workbook.xml.rels', self::WBRELS);
        $zip->addFromString('xl/styles.xml', self::STYLES);
        $zip->addFile($berkasSheet, 'xl/worksheets/sheet1.xml');
        if ($logo) {
            // tinggi logo 68 pt (kira-kira lima baris kop), lebar mengikuti perbandingan gambar
            $cy = 68 * 12700;
            $cx = (int) round($cy * $logo['lebar'] / max(1, $logo['tinggi']));
            $zip->addFromString('xl/worksheets/_rels/sheet1.xml.rels', self::HEAD
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing" Target="../drawings/drawing1.xml"/></Relationships>');
            $zip->addFromString('xl/drawings/drawing1.xml', self::HEAD
                . '<xdr:wsDr xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main">'
                . '<xdr:oneCellAnchor><xdr:from><xdr:col>0</xdr:col><xdr:colOff>38100</xdr:colOff><xdr:row>0</xdr:row><xdr:rowOff>38100</xdr:rowOff></xdr:from>'
                . '<xdr:ext cx="' . $cx . '" cy="' . $cy . '"/>'
                . '<xdr:pic><xdr:nvPicPr><xdr:cNvPr id="2" name="Logo" descr="Lambang Kabupaten Hulu Sungai Tengah"/><xdr:cNvPicPr><a:picLocks noChangeAspect="1"/></xdr:cNvPicPr></xdr:nvPicPr>'
                . '<xdr:blipFill><a:blip xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" r:embed="rId1"/><a:stretch><a:fillRect/></a:stretch></xdr:blipFill>'
                . '<xdr:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="' . $cx . '" cy="' . $cy . '"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></xdr:spPr></xdr:pic>'
                . '<xdr:clientData/></xdr:oneCellAnchor></xdr:wsDr>');
            $zip->addFromString('xl/drawings/_rels/drawing1.xml.rels', self::HEAD
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="../media/image1.png"/></Relationships>');
            $zip->addFile($logo['berkas'], 'xl/media/image1.png');
        }
        $zip->close();

        @unlink($berkasData);
        @unlink($berkasSheet);

        return $berkasZip;
    }

    /**
     * Baris 1-9: kop surat, garis ganda, judul laporan, keterangan.
     *
     * @return array{0:string, 1:array<int,string>} [xml baris, daftar sel gabungan]
     */
    private static function bangunKop(array $kop, int $jumlahKolom): array
    {
        $akhir  = self::kolom(max(0, $jumlahKolom - 1));
        $xml    = '';
        $gabung = [];

        foreach (self::KOP_BARIS as $i => [$teks, $gaya, $tinggi]) {
            $r = $i + 1;
            $xml .= '<row r="' . $r . '" ht="' . $tinggi . '" customHeight="1">' . self::sel('A' . $r, $gaya, $teks);
            if ($gaya === self::G_KOP_GARIS) {
                // garis tebal harus melintang di seluruh kolom
                for ($k = 1; $k < $jumlahKolom; $k++) {
                    $xml .= '<c r="' . self::kolom($k) . $r . '" s="' . self::G_KOP_GARIS . '"/>';
                }
            }
            $xml .= '</row>';
            $gabung[] = 'A' . $r . ':' . $akhir . $r;
        }

        // Baris 6: garis tipis di bawah garis tebal
        $xml .= '<row r="6" ht="4" customHeight="1">';
        for ($k = 0; $k < $jumlahKolom; $k++) {
            $xml .= '<c r="' . self::kolom($k) . '6" s="' . self::G_GARIS_TIPIS . '"/>';
        }
        $xml .= '</row>';

        // Baris 7-8: judul laporan + keterangan
        $xml .= '<row r="7" ht="24" customHeight="1">' . self::sel('A7', self::G_JUDUL_LAP, mb_strtoupper((string) ($kop['judul'] ?? ''))) . '</row>';
        $gabung[] = 'A7:' . $akhir . '7';
        $xml .= '<row r="8" ht="16" customHeight="1">' . self::sel('A8', self::G_KETERANGAN, (string) ($kop['keterangan'] ?? '')) . '</row>';
        $gabung[] = 'A8:' . $akhir . '8';
        $xml .= '<row r="9" ht="6" customHeight="1"/>';

        return [$xml, $gabung];
    }

    /**
     * Blok tanda tangan di kanan bawah tabel (maksimal tiga kolom terakhir).
     *
     * @return array{0:string, 1:array<int,string>}
     */
    private static function bangunTtd(array $kop, int $mulai, int $jumlahKolom): array
    {
        $lebarBlok = max(1, min(3, $jumlahKolom));
        $dari      = self::kolom($jumlahKolom - $lebarBlok);
        $sampai    = self::kolom($jumlahKolom - 1);
        $tanggal   = $kop['tanggal'] ?? (function_exists('now') ? now()->locale('id')->translatedFormat('j F Y') : date('j F Y'));
        $oleh      = (string) ($kop['oleh'] ?? '');

        $baris = [
            ['Barabai, ' . $tanggal, self::G_TTD, 16],
            ['Yang mencetak laporan,', self::G_TTD, 16],
            ['', self::G_TTD, 26],
            ['', self::G_TTD, 26],
            [$oleh, self::G_TTD_NAMA, 16],
        ];
        $xml    = '';
        $gabung = [];
        foreach ($baris as $i => [$teks, $gaya, $tinggi]) {
            $r = $mulai + $i;
            $xml .= '<row r="' . $r . '" ht="' . $tinggi . '" customHeight="1">';
            $xml .= $teks === ''
                ? '<c r="' . $dari . $r . '" s="' . $gaya . '"/>'
                : self::sel($dari . $r, $gaya, $teks);
            $xml .= '</row>';
            if ($lebarBlok > 1) {
                $gabung[] = $dari . $r . ':' . $sampai . $r;
            }
        }

        return [$xml, $gabung];
    }

    /** Pilih gaya sel isi tabel: lencana berwarna untuk Grading/Status, huruf tebal untuk nomor tiket, tengah untuk angka. */
    private static function gayaIsi(mixed $v): int
    {
        if (is_int($v) || is_float($v)) {
            return self::G_ISI_TENGAH;
        }
        $t = (string) $v;
        if (isset(self::LENCANA[$t])) {
            return self::LENCANA[$t];
        }
        if (preg_match('/^\d{6}-[A-Z]{2}-[A-Z0-9]{3}-[A-Z0-9]{4}$/', $t)) {
            return self::G_NOMOR_TIKET;
        }
        if (preg_match('/^\d+([.,]\d+)?%$/', $t)) {
            return self::G_ISI_TENGAH;
        }

        return self::G_ISI;
    }

    /** Satu sel: angka disimpan sebagai angka, selain itu sebagai teks. */
    private static function sel(string $ref, int $gaya, mixed $v): string
    {
        if (is_int($v) || is_float($v)) {
            return '<c r="' . $ref . '" s="' . $gaya . '"><v>' . $v . '</v></c>';
        }

        return '<c r="' . $ref . '" s="' . $gaya . '" t="inlineStr"><is><t xml:space="preserve">'
            . self::bersih((string) $v) . '</t></is></c>';
    }

    /** Buang karakter yang dilarang XML lalu ubah &, <, > dan tanda petik. */
    private static function bersih(string $t): string
    {
        $t = mb_scrub($t);
        $t = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', $t) ?? '';

        return htmlspecialchars($t, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** Panjang baris terpanjang (untuk lebar kolom). */
    private static function lebarTeks(string $t): int
    {
        $maks = 0;
        foreach (explode("\n", $t) as $baris) {
            $maks = max($maks, mb_strlen($baris));
        }

        return $maks;
    }

    /** 0 -> A, 25 -> Z, 26 -> AA */
    private static function kolom(int $i): string
    {
        $huruf = '';
        $i++;
        while ($i > 0) {
            $huruf = chr(65 + (($i - 1) % 26)) . $huruf;
            $i = intdiv($i - 1, 26);
        }

        return $huruf;
    }
}
