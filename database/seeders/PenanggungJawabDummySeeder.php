<?php

namespace Database\Seeders;

use App\Models\Unit;
use Illuminate\Database\Seeder;

/**
 * Mengisi nama dan nomor WhatsApp penanggung jawab unit dengan DATA DUMMY
 * supaya halaman Konfigurasi (tabel Unit) tidak kosong saat demo/pengembangan.
 *
 * Aman dijalankan berulang: hanya mengisi kolom yang masih kosong, sehingga data asli
 * (atau data yang sudah diubah lewat halaman Konfigurasi) tidak tertimpa.
 *
 * Nomor WhatsApp memakai pola 628110000xxx (bukan nomor nyata). Ganti dengan nomor asli
 * lewat halaman Konfigurasi sebelum dipakai sungguhan.
 *
 * Jalankan:  php artisan db:seed --class=PenanggungJawabDummySeeder
 */
class PenanggungJawabDummySeeder extends Seeder
{
    public function run(): void
    {
        $terisi = 0;

        foreach (self::data() as $kode => [$nama, $noWa]) {
            $unit = Unit::where('kode', $kode)->first();

            if (! $unit) {
                continue;
            }

            $ubah = false;

            if (blank($unit->penanggung_jawab)) {
                $unit->penanggung_jawab = $nama;
                $ubah = true;
            }
            if (blank($unit->no_wa)) {
                $unit->no_wa = $noWa;
                $ubah = true;
            }

            if ($ubah) {
                $unit->save();
                $terisi++;
            }
        }

        $this->command?->info("Penanggung jawab dummy: {$terisi} unit terisi (yang sudah punya data dilewati).");
    }

    /** @return array<string, array{0:string, 1:string}> kode unit => [nama penanggung jawab, nomor WhatsApp] */
    public static function data(): array
    {
        return [
            'B0001' => ['apt. Eka Setiawan, S.Farm', '628110000001'],   // APOTEK RANAP
            'B0002' => ['Irfan Nugraha, S.E', '628110000002'],   // GUDANG FARMASI
            'B0003' => ['Ns. Hairul Pratama, S.Kep', '628110000003'],   // AL - AFIAT LT.3
            'B0006' => ['Ns. Syahrani Anwar, S.Kep', '628110000005'],   // AL - HUSNA (NICU)
            'B0007' => ['Ns. Erni Nugraha, S.Kep', '628110000006'],   // ASY-SYAFAAH (ICU)
            'B0008' => ['Ns. Rabiatul Fauzi, S.Kep', '628110000007'],   // ASY-SYIFA (PICU)
            'B0010' => ['Ns. Putri Santoso, S.Kep', '628110000008'],   // AL - AFIAT LT.2 (NIFAS)
            'B0011' => ['Ns. Syahrani Noorjannah, S.Kep', '628110000009'],   // AR - RAIHAN (KAMAR OPERASI)
            'B0012' => ['Ns. Irfan Rahman, S.Kep', '628110000010'],   // DARUSSALAM
            'B0014' => ['apt. Siti Wati, S.Farm', '628110000011'],   // APOTEK RAJAL
            'B0016' => ['Ns. Maulana Aminah, S.Kep', '628110000012'],   // AL - ADN LT.3
            'B0017' => ['Ns. Irfan Saputra, S.Kep', '628110000013'],   // HEMODIALISA
            'B0018' => ['apt. Noor Noorjannah, S.Farm', '628110000014'],   // APOTEK IGD
            'B0020' => ['Ns. Rizky Anwar, S.Kep', '628110000016'],   // UNIT TRANSFUSI DARAH
            'B0021' => ['Yuliana Lestari, A.Md', '628110000017'],   // KAMAR JENAZAH
            'B0022' => ['dr. Rabiatul Adawiyah', '628110000018'],   // POLI ANAK
            'B0024' => ['Ns. Putri Nugraha, S.Kep', '628110000019'],   // POLI BEDAH
            'B0025' => ['dr. Rina Fauzi', '628110000020'],   // POLI DOTS
            'B0026' => ['dr. Maulana Maimunah', '628110000021'],   // POLI GIGI DAN MULUT
            'B0027' => ['Ns. Putri Amalia, S.Kep', '628110000022'],   // POLI JANTUNG
            'B0028' => ['dr. Gusti Hartono', '628110000023'],   // POLI KULIT DAN KELAMIN
            'B0029' => ['dr. Mulyadi Hartono', '628110000024'],   // POLI MATA
            'B0031' => ['Ns. Irfan Anwar, S.Kep', '628110000025'],   // POLI OBGYN / KANDUNGAN
            'B0032' => ['dr. Rina Ramadhan', '628110000026'],   // POLI ORTHOPEDI
            'B0033' => ['dr. Gusti Gani', '628110000027'],   // POLI PARU
            'B0034' => ['Ns. Saifullah Susanti, S.Kep', '628110000028'],   // POLI PENYAKIT DALAM
            'B0035' => ['dr. Ahmad Susanti', '628110000029'],   // POLI PSIKIATRI / JIWA
            'B0037' => ['dr. Yuliana Anwar', '628110000030'],   // POLI REHAB NARKOBA
            'B0038' => ['Ns. Ahmad Lestari, S.Kep', '628110000031'],   // POLI SYARAF
            'B0039' => ['dr. Putri Prasetya', '628110000032'],   // POLI THT
            'B0041' => ['dr. Ramadhan Rahman', '628110000033'],   // POLI VCT / HIV
            'B0042' => ['Ns. Rizky Anggraini, S.Kep', '628110000034'],   // FISIOTERAPI
            'B0046' => ['Saifullah Aminah, S.E', '628110000036'],   // GIZI
            'B0047' => ['Mulyadi Rahman, S.KM', '628110000037'],   // KESLING
            'B0048' => ['Santi Syahputra, S.T', '628110000038'],   // IPSRS
            'B0050' => ['Saifullah Yusuf, A.Md', '628110000039'],   // SATPAM
            'B0051' => ['Ns. Santi Yusuf, S.Kep', '628110000040'],   // CSSD
            'B0052' => ['Lina Nugraha, S.Sos', '628110000041'],   // RUMAH SAKIT BALANGAN
            'B0053' => ['Noor Hikmah, S.Sos', '628110000042'],   // PIHAK KE 3 / TIM JKN
            'B0055' => ['Rabiatul Rosyidah, S.E', '628110000044'],   // AMBULANCE
            'B0056' => ['Hamdani Hikmah, A.Md', '628110000045'],   // REKAM MEDIK
            'B0057' => ['Nurul Hidayat, S.Sos', '628110000046'],   // EXPIRED DATE
            'B0059' => ['Masrah Maimunah, S.Sos', '628110000047'],   // PBF
            'B0060' => ['Wahyu Maimunah, S.E', '628110000048'],   // GUDANG LIMBAH B3
            'B0061' => ['Ns. Saifullah Kartika, S.Kep', '628110000049'],   // EMERGENCY
            'B0062' => ['Erni Wahyuni, S.Sos', '628110000050'],   // GFK
            'B0063' => ['Sri Gani, A.Md', '628110000051'],   // LAUNDRY
            'B0065' => ['Mulyadi Hidayat, S.E', '628110000052'],   // KASIR
            'B0066' => ['Rabiatul Aisyah, A.Md', '628110000053'],   // INSTALASI ICT
            'B0067' => ['Santi Kartika, S.H', '628110000054'],   // KOMITE PPI
            'B0068' => ['Ns. Sri Amalia, S.Kep', '628110000055'],   // IGD PONEK
            'B0069' => ['dr. Fauzi Yusuf', '628110000056'],   // POLIKLINIK 1
            'B0070' => ['dr. Rina Hartono', '628110000057'],   // POLIKLINIK 2
            'B0071' => ['Ns. Hamdani Kartika, S.Kep', '628110000058'],   // POLI MCU
            'B0072' => ['Rahmat Ramadhan, A.Md', '628110000059'],   // RESEPSIONIS
            'B0073' => ['dr. Maulana Kusuma', '628110000060'],   // POLI PSIKOLOG
            'B0076' => ['Ns. Rahmat Aminah, S.Kep', '628110000061'],   // AL - ADN LT.2
            'B0081' => ['dr. Hamdani Maimunah', '628110000063'],   // POLI KONSERVASI GIGI
            'B0082' => ['Budi Aminah, S.E', '628110000064'],   // RUANG DIREKTUR
            'B0083' => ['Eka Gani, S.KM', '628110000065'],   // SUB. BAGIAN KEPEGAWAIAN DAN SDM
            'B0084' => ['Saifullah Anwar, S.H', '628110000066'],   // KEUANGAN
            'B0085' => ['Jainudin Saputra, S.E', '628110000067'],   // BIDANG ADMINISTRASI UMUM DAN KEUANGAN
            'B0086' => ['Wahyu Yusuf, S.KM', '628110000068'],   // BIDANG PELAYANAN MEDIK
            'B0087' => ['Mulyadi Amalia, S.H', '628110000069'],   // BIDANG PELAYANAN NON MEDIK
            'B0088' => ['Siti Hidayat, S.E', '628110000070'],   // KEPERAWATAN
            'B0089' => ['Rahmat Hartono, S.KM', '628110000071'],   // SUB. BAGIAN PERENCANAAN DAN KEUANGAN
            'B0091' => ['Santi Pratama, A.Md', '628110000073'],   // LOKET KEUR
            'B0092' => ['apt. Lina Anggraini, S.Farm', '628110000074'],   // FARMASI KLINIS
            'B0094' => ['Saifullah Ramadhan, A.Md', '628110000075'],   // LOKET RAWAT INAP
            'B0096' => ['Ramadhan Santoso, S.Sos', '628110000076'],   // PORTAL
            'B0099' => ['Ns. Putri Aminah, S.Kep', '628110000079'],   // POLI BEDAH SARAF
            'B0100' => ['Lina Wati, S.E', '628110000080'],   // CLEANING SERVICE
            'B0101' => ['Ns. Putri Maimunah, S.Kep', '628110000081'],   // AL - ADN LT.4
            'B0102' => ['Ns. Abdul Hidayat, S.Kep', '628110000082'],   // AL - MUKARRAMAH (JIWA)
            'B0103' => ['Ns. Fauzi Wati, S.Kep', '628110000083'],   // AL - ADN LT.1
            'B0104' => ['dr. Normaliani Anwar', '628110000084'],   // POLI VAKSINASI
            'B0105' => ['Ns. Putri Anggraini, S.Kep', '628110000085'],   // GENERATOR OKSIGEN
            'B0106' => ['Ahmad Adawiyah, S.KM', '628110000086'],   // MANAJER PELAYANAN PASIEN (MPP)
            'B0108' => ['Jainudin Prasetya, S.H', '628110000087'],   // SUB. BAGIAN RUMAH TANGGA HUKUM DAN HUMAS
            'B0109' => ['Ns. Ramadhan Kartika, S.Kep', '628110000088'],   // POLI BEDAH MULUT
            'B0110' => ['Masrah Amalia, A.Md.AK', '628110000089'],   // LABORATORIUM PA
            'B0111' => ['Ns. Eka Noorjannah, S.Kep', '628110000090'],   // KEMOTERAPI
            'B0112' => ['apt. Erni Anggraini, S.Farm', '628110000091'],   // APOTEK IBS
            'B0113' => ['Fauzi Maimunah, S.E', '628110000092'],   // KEROHANIAN
            'B0115' => ['Maulana Prasetya, A.Md.AK', '628110000093'],   // LABORATORIUM MIKROBIOLOGI
            'B0116' => ['Ns. Rina Permana, S.Kep', '628110000094'],   // HIGH CARE UNIT (HCU)
            'B0117' => ['dr. Budi Amalia', '628110000095'],   // POLI GIZI
            'B0118' => ['Ns. Muhammad Susanti, S.Kep', '628110000096'],   // CATHLAB
            'B0119' => ['Ns. Erni Aisyah, S.Kep', '628110000097'],   // POLI BEDAH ONKOLOGI
            'B0120' => ['Ns. Rahmat Santoso, S.Kep', '628110000098'],   // AL - HUSNA (PERINATOLOGI)
        ];
    }
}
