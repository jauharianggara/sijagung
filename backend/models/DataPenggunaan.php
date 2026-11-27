<?php



namespace backend\models;



use Yii;

use yii\base\Model;

use yii\data\ActiveDataProvider;

use yii\data\SqlDataProvider;

use yii\helpers\ArrayHelper;



class DataPenggunaan extends Model

{

    public $tahun;

    public $bulan;

    public $id_plant;

    public $id_user;

    public $provinsi_plant;

    public $provinsi_gabungan_plant;

    public $pulau_plant;



    public $kota_kabupaten_plant;





    public $tahun_awal, $tahun_akhir, $bulan_awal, $bulan_akhir;

    public function rules()

    {

        return [

            [['id_plant','provinsi_plant','provinsi_gabungan_plant','pulau_plant','id_user'], 'integer'],

            [['tahun_awal', 'tahun_akhir', 'bulan_awal', 'bulan_akhir'], 'integer'],

            // SPBE D.1 — rentang nilai input (batch 5 spora 80a57a3)
            [['bulan_awal', 'bulan_akhir'], 'integer', 'min' => 1, 'max' => 12, 'tooSmall' => 'Bulan harus 1–12.', 'tooBig' => 'Bulan harus 1–12.'],
            [['tahun_awal', 'tahun_akhir'], 'integer', 'min' => 2020, 'max' => 2035, 'tooSmall' => 'Tahun harus 2020–2035.', 'tooBig' => 'Tahun harus 2020–2035.'],

        ];

    }



    public function attributeLabels()

    {

        return [

            'id_plant' => 'Plant',

        ];

    }



    public function getData($params)

    {

        $this->load($params);



        $tanggalAwal = new \DateTime();

        $tanggalAwal->setDate($this->tahun_awal, $this->bulan_awal, 1);

        $tanggalAwal->modify('-1 month');



        $this->tahun_awal = $tanggalAwal->format('Y');

        $this->bulan_awal = $tanggalAwal->format('m');



        $tanggalAkhir = new \DateTime();

        $tanggalAkhir->setDate($this->tahun_akhir, $this->bulan_akhir, 1);



        $queryStok = InputDataStok::find();

        $queryStok->joinWith(['plant','plant.provinsi','plant.provinsi.provinsiGabungan','plant.provinsi.pulau']);

        $queryStok->where("(tahun,bulan) >= (:tahunAwal,:bulanAwal) AND (tahun,bulan) <= (:tahunAkhir,:bulanAkhir) ", [':tahunAwal' => (int) $this->tahun_awal, ':bulanAwal' => (int) $this->bulan_awal, ':tahunAkhir' => (int) $this->tahun_akhir, ':bulanAkhir' => (int) $this->bulan_akhir]); // SPBE D.7 — parameter terikat

        $queryStok->andFilterWhere([

            'id_user' => $this->id_user

        ]);

        $queryStok->andFilterWhere(['>=', 'tahun', $this->tahun_awal]);

        $queryStok->andFilterWhere(['<=', 'tahun', $this->tahun_akhir]);

        $queryStok->andFilterWhere(['=', 'profil_plant.ip_provinsi', $this->provinsi_plant]);

        $queryStok->andFilterWhere(['=', 'profil_plant.ip_kota', $this->kota_kabupaten_plant]);



        $dataProviderStok = new ActiveDataProvider([

            'query' => $queryStok,

            'pagination' => false,

        ]);



        $queryPembelian = InputDataPembelian::find();

        $queryPembelian->joinWith(['plant','plant.provinsi','plant.provinsi.provinsiGabungan','plant.provinsi.pulau']);

        $queryPembelian->where("(tahun,bulan) >= (:tahunAwal,:bulanAwal) AND (tahun,bulan) <= (:tahunAkhir,:bulanAkhir) ", [':tahunAwal' => (int) $this->tahun_awal, ':bulanAwal' => (int) $this->bulan_awal, ':tahunAkhir' => (int) $this->tahun_akhir, ':bulanAkhir' => (int) $this->bulan_akhir]); // SPBE D.7 — parameter terikat

        $queryPembelian->andFilterWhere([

            'id_user' => $this->id_user

        ]);

        $queryPembelian->andFilterWhere(['>=', 'tahun', $this->tahun_awal]);

        $queryPembelian->andFilterWhere(['<=', 'tahun', $this->tahun_akhir]);

        $queryPembelian->andFilterWhere(['=', 'profil_plant.ip_provinsi', $this->provinsi_plant]);

        $queryPembelian->andFilterWhere(['=', 'profil_plant.ip_kota', $this->kota_kabupaten_plant]);

        $dataProviderPembelian = new ActiveDataProvider([

            'query' => $queryPembelian,

            'pagination' => false,

        ]);



        $queryPlant = ProfilPlant::find()

            ->orderBy([

                'nama_plant' => SORT_ASC

            ]);

        $queryPlant->andFilterWhere(['=', 'id_user', $this->id_user]);



        $dataProviderPlant = new ActiveDataProvider([

            'query' => $queryPlant,

            'pagination' => false,

        ]);



        $tanggalAwal->modify('1 month');

        $tanggalAkhir->modify('1 month');

        $interval = new \DateInterval('P1M');

        $period = new \DatePeriod($tanggalAwal, $interval, $tanggalAkhir);



        $dataPengunaan = [];

        foreach ($dataProviderPlant->getModels() as $plant) {

            $dataPengunaan[$plant->id_user]['nama'] = $plant->nama_plant;

            $dataPengunaan[$plant->id_user]['id'] = $plant->id;

            $dataPengunaan[$plant->id_user]['id_user'] = $plant->id_user;

            $dataPengunaan[$plant->id_user]['id_provinsi'] = $plant->ip_provinsi;

            $dataPengunaan[$plant->id_user]['provinsi'] = $plant->provinsi->nama;

            $dataPengunaan[$plant->id_user]['id_provinsi_gabungan'] = $plant->provinsi->provinsiGabungan->id;

            $dataPengunaan[$plant->id_user]['provinsi_gabungan'] = $plant->provinsi->provinsiGabungan->nama;

            $dataPengunaan[$plant->id_user]['id_pulau'] = $plant->provinsi->pulau->id;

            $dataPengunaan[$plant->id_user]['pulau'] = $plant->provinsi->pulau->nama;



            foreach ($period as $dt) {

                $dataPengunaan[$plant->id_user]['data'][$dt->format('Y')][$dt->format('n')]['pembelian'] = 0;

                $dataPengunaan[$plant->id_user]['data'][$dt->format('Y')][$dt->format('n')]['pembelianKaTerima'] = 0;

                $dataPengunaan[$plant->id_user]['data'][$dt->format('Y')][$dt->format('n')]['stok'] = 0;

            }

        }

        foreach ($dataProviderStok->getModels() as $stok) {

            $dataPengunaan[$stok->id_plant]['data'][$stok->tahun][$stok->bulan]['stok'] = $stok->jumlah_stok;

        }



        foreach ($dataProviderPembelian->getModels() as $pembelian) {

            $dataPengunaan[$pembelian->id_plant]['data'][$pembelian->tahun][$pembelian->bulan]['pembelian'] = $pembelian->konversiVolume14;

            $dataPengunaan[$pembelian->id_plant]['data'][$pembelian->tahun][$pembelian->bulan]['pembelianKaTerima'] = $pembelian->quantity_terima;



        }



        $result = [];

        

        foreach ($dataPengunaan as $key => $penggunaan) {

            $id_plant = $penggunaan['id'];

            $nama = $penggunaan['nama'];

            $id_provinsi = $penggunaan['id_provinsi'];

            $provinsi = $penggunaan['provinsi'];

            $id_provinsi_gabungan = $penggunaan['id_provinsi_gabungan'];

            $provinsi_gabungan = $penggunaan['provinsi_gabungan'];

            $id_pulau = $penggunaan['id_pulau'];

            $pulau = $penggunaan['pulau'];

            $id_user = $penggunaan['id_user'];



            foreach ($period as $dt) {

                $tahun = $dt->format('Y');

                $bulan = (int) $dt->format('m');



                $tanggalSebelumnya = $dt->modify('-1 month');

                $tahunSebelumnya = $tanggalSebelumnya->format('Y');

                $bulanSebelumnya = (int) $tanggalSebelumnya->format('m');



                $stokBulanLalu = $dataPengunaan[$id_user]['data'][$tahunSebelumnya][$bulanSebelumnya]['stok'];

                $volumePembelian = $dataPengunaan[$id_user]['data'][$tahun][$bulan]['pembelian'];

                $volumePembelianKaTerima =  $dataPengunaan[$id_user]['data'][$tahun][$bulan]['pembelianKaTerima'];

                $stok = $dataPengunaan[$id_user]['data'][$tahun][$bulan]['stok'];



                $stokBulanLalu =  $stokBulanLalu? $stokBulanLalu:0;

                $volumePembelian =  $volumePembelian? $volumePembelian:0;

                $volumePembelianKaTerima =  $volumePembelianKaTerima? $volumePembelianKaTerima:0;



                $stok =  $stok? $stok:0;

                //$result[$id_plant]['data'][$tahun][$bulan]['penggunaan'] = $stokBulanLalu + $volumePembelian - $stok;

                $result[$id_user.''.$tahun.''.$bulan]['id'] = $id_plant;

                $result[$id_user.''.$tahun.''.$bulan]['nama_plant'] = $nama;

                $result[$id_user.''.$tahun.''.$bulan]['id_provinsi_plant'] = $id_provinsi;

                $result[$id_user.''.$tahun.''.$bulan]['provinsi_plant'] = $provinsi;

                $result[$id_user.''.$tahun.''.$bulan]['id_provinsi_gabungan'] = $id_provinsi_gabungan;

                $result[$id_user.''.$tahun.''.$bulan]['provinsi_gabungan_plant'] = $provinsi_gabungan;

                $result[$id_user.''.$tahun.''.$bulan]['id_pulau'] = $id_pulau;

                $result[$id_user.''.$tahun.''.$bulan]['pulau_plant'] = $pulau;

                $result[$id_user.''.$tahun.''.$bulan]['id_user'] = $id_user;

                $result[$id_user.''.$tahun.''.$bulan]['tahun'] = $tahun;

                $result[$id_user.''.$tahun.''.$bulan]['bulan'] = $bulan;

                $result[$id_user.''.$tahun.''.$bulan]['tahun_sebelumnya'] = $tahunSebelumnya;

                $result[$id_user.''.$tahun.''.$bulan]['bulan_sebelumnya'] = $bulanSebelumnya;

                $result[$id_user.''.$tahun.''.$bulan]['bulan_label'] = $this->getBulanLabel($bulan);

                $result[$id_user.''.$tahun.''.$bulan]['stokBulanLalu'] = $stokBulanLalu;

                $result[$id_user.''.$tahun.''.$bulan]['stok'] = $stok;

                $result[$id_user.''.$tahun.''.$bulan]['volumePembelian'] = $volumePembelian;

                $result[$id_user.''.$tahun.''.$bulan]['volumePembelianKaTerima'] = $volumePembelianKaTerima;

                $result[$id_user.''.$tahun.''.$bulan]['penggunaan'] = $stokBulanLalu + $volumePembelian - $stok;

            }

        }

        return $result;

    }



    public function getBulanLabel($bulan)

    {

        $label = array(

            "0" => "",

            "1" => "Januari",

            "2" => "Februari",

            "3" => "Maret",

            "4" => "April",

            "5" => "Mei",

            "6" => "Juni",

            "7" => "Juli",

            "8" => "Agustus",

            "9" => "September",

            "10" => "Oktober",

            "11" => "November",

            "12" => "Desember",

        );

        return $label[$bulan];

    }

}

?>