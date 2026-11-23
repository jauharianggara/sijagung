<?php

namespace backend\models;

use Yii;
use yii\base\Model;
use yii\helpers\ArrayHelper;
use yii\data\ActiveDataProvider;
use backend\models\InputDataPembelian;

/**
 * InputDataPembelianSearch represents the model behind the search form of `backend\models\InputDataPembelian`.
 */
class LandingPembelian extends InputDataPembelian
{
    public $wilayah;
    public $nama_plant;
    public $provinsi_plant;
    public $kota_kabupaten_plant;
    public $tahun_awal, $tahun_akhir, $bulan_awal, $bulan_akhir, $minggu_awal, $minggu_akhir;

    /**
     * @inheritdoc
     */
    public function rules()
    {
        return [
            [['nama_plant', 'provinsi_plant', 'kota_kabupaten_plant'], 'string', 'max' => 255],
            [['id', 'tahun', 'wilayah'], 'integer'],
            [['bulan', 'nama_plant', 'provinsi_plant', 'kota_kabupaten_plant'], 'safe'],
            [['tahun_awal', 'tahun_akhir', 'bulan_awal', 'bulan_akhir', 'minggu_awal', 'minggu_akhir'], 'integer'],
        ];
    }

    /**
     * @inheritdoc
     */
    public function scenarios()
    {
        // bypass scenarios() implementation in the parent class
        return Model::scenarios();
    }

    /**
     * Creates data provider instance with search query applied
     *
     * @param array $params
     *
     * @return ActiveDataProvider
     */
    public function search($params)
    {
        $query = InputDataPembelian::find();
        $query->joinWith(['plant']);

        // add conditions that should always apply here

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => false,
        ]);

        $dataProvider->sort->attributes['nama_plant'] = [
            // The tables are the ones our relation are configured to
            // in my case they are prefixed with "tbl_"
            'asc' => ['profil_plant.nama_plant' => SORT_ASC],
            'desc' => ['profil_plant.nama_plant' => SORT_DESC],
        ];

        $this->load($params);

        if (!$this->validate()) {
            return $dataProvider;
        }
        //$this->wilayah =2;

        $tanggalHariIni = new \DateTime();

        $tanggalAwal = new \DateTime();
        $tanggalAwal->setDate($this->tahun_awal, $this->bulan_awal, 1);

        $tanggalAkhir = new \DateTime();
        $tanggalAkhir->setDate($this->tahun_akhir, $this->bulan_akhir, 1);

        $tanggal = new \DateTime();
        $tanggal->modify('-3 month');
        if ($tanggalAwal > $tanggal) {
            $this->bulan_awal = (int) $tanggal->format('m');
            $this->tahun_awal = $tanggal->format('Y');
        }

        $diffAkhir = $tanggal->diff($tanggalAkhir);
        if ($tanggalAkhir > $tanggal) {
            $this->bulan_akhir = (int) $tanggal->format('m');
            $this->tahun_akhir = $tanggal->format('Y');
        }
        // grid filtering conditions
        $query->andFilterWhere([
            'id' => $this->id,
            'id_plant' => $this->id_plant,
            'tahun' => $this->tahun,
            'bulan' => $this->bulan,
        ]);

        //$this->wilayah = 2;
        $query->andFilterWhere(['=', 'profil_plant.id', $this->nama_plant]);
        $query->andFilterWhere(['=', 'profil_plant.ip_provinsi', $this->provinsi_plant]);
        $query->andFilterWhere(['=', 'profil_plant.ip_kota', $this->kota_kabupaten_plant]);

        $query->andFilterWhere(['=', 'profil_plant.id', $this->nama_plant]);
        $query->andFilterWhere(['=', 'profil_plant.ip_provinsi', $this->provinsi_plant]);
        $query->andFilterWhere(['=', 'profil_plant.ip_kota', $this->kota_kabupaten_plant]);

        $query->where("(tahun,bulan) >= (" . $this->tahun_awal . "," . $this->bulan_awal . ") AND (tahun,bulan) <= (" . $this->tahun_akhir . "," . $this->bulan_akhir . ") ");
        $query->andFilterWhere(['>=', 'tahun', $this->tahun_awal]);
        $query->andFilterWhere(['<=', 'tahun', $this->tahun_akhir]);

        if ($this->wilayah == 1) {
            // nasional
            $pulau = Pulau::find()->orderBy(['id'=> SORT_ASC])->all();
            $result = [];
            foreach ($pulau as $item) {
                $result[$item->id] = [
                    'id' => $item->id,
                    'nama' => ucwords(strtolower($item->nama)),
                ];
            }
        } elseif ($this->wilayah == 2) {
            // provinsi
            $provinsi = Provinsi::find()->orderBy(['id'=> SORT_ASC])->all();
            $result = [];
            foreach ($provinsi as $item) {
                $result[$item->id] = [
                    'id' => $item->id,
                    'nama' => ucwords(strtolower($item->nama)),
                ];
            }
        } elseif ($this->wilayah == 3) {
            // provinsi gabungan
            $provinsiGabungan = ProvinsiGabungan::find()->orderBy(['id'=> SORT_ASC])->all();
            $result = [];
            foreach ($provinsiGabungan as $item) {
                $result[$item->id] = [
                    'id' => $item->id,
                    'nama' => ucwords(strtolower($item->nama)),
                ];
            }
        } else {
            // plant
            $plant = ProfilPlant::find()->orderBy(['nama'=> SORT_ASC])->all();
            $result = [];
            foreach ($plant as $item) {
                $result[$item->id_user] = [
                    'id' => $item->id_user,
                    'nama' => ucwords(strtolower($item->nama_plant)),
                ];
            }
        }

        $tanggalAwal = new \DateTime($this->tahun_awal . "-" . $this->bulan_awal . "-01");
        $tanggalAkhir = new \DateTime($this->tahun_akhir . "-" . $this->bulan_akhir . "-01");
        $interval = $tanggalAwal->diff($tanggalAkhir);
        $intervalBulan = $interval->m + ($interval->y * 12);

        $no = 1;
        $sumHarga = 0;
        $countHarga = 0;

        foreach ($dataProvider->getModels() as $item) {
            //if($item->quantity_terima > 0){
            $volume = $item->konversiVolume14 / 1000;
            $harga_semua = $item->konversiHarga14;

            if ($this->wilayah == 1) {
                // nasional
                $id = $item->plant->provinsi->id_pulau;
            } elseif ($this->wilayah == 2) {
                // provinsi
                $id = $item->plant->ip_provinsi;
            } elseif ($this->wilayah == 3) {
                // provinsi gabungan
                $id = $item->plant->provinsi->id_provinsi_gabungan;
            }else {
                // plant
                $id = $item->id_plant;
            }
            //$result[$id]['nama'] .= $item->id.' ';

            if ($item->quantity_terima > 0) {
                $result[$id]['tahun'][$item->tahun][(int) $item->bulan]['count']++;
                $result[$id]['tahun'][$item->tahun][(int) $item->bulan]['volume'] += $volume;
                $result[$id]['tahun'][$item->tahun][(int) $item->bulan]['harga_semua'] += $harga_semua;
                $sumHarga += $harga_semua;
                $countHarga++;
            } else {
                //echo $item->harga_terima.'<br>';
            }
            //}


        }

        foreach ($result as $item) {
            foreach ($item['tahun'] as $tahun => $valueTahun) {
                foreach ($valueTahun as $bulan => $valueBulan) {
                    $harga = 0;
                    $harga = $valueBulan['harga_semua'] / $valueBulan['count'];
                    $result[$item['id']]['tahun'][$tahun][$bulan]['harga'] = $harga;
                }
            }
        }
        /**
        if ($this->wilayah > 2) {
            // nasional
            $result['13']['nama'] = 'Sumatera Barat & Lampung';
            $result['31']['nama'] = 'DKI Jakarta & Banten';
            $result['61']['nama'] = 'Kalimantan Barat & Kalimantan Selatan';
            foreach ($result as $item) {
                if ($item['id'] == '18') {
                    foreach ($item['tahun'] as $tahun => $itemTahun) {
                        foreach ($itemTahun as $bulan => $itemBulan) {
                            $result['13']['tahun'][$tahun][$bulan]['volume'] += $itemBulan['volume'];
                            $result['13']['tahun'][$tahun][$bulan]['harga_semua'] += $itemBulan['harga_semua'];
                            $result['13']['tahun'][$tahun][$bulan]['count'] += $itemBulan['count'];
                            $result['13']['tahun'][$tahun][$bulan]['harga'] = $result[13]['tahun'][$tahun][$bulan]['harga_semua'] / $result['13']['tahun'][$tahun][$bulan]['count'];
                        }
                    }
                } elseif ($item['id'] == '63') {
                    foreach ($item['tahun'] as $tahun => $itemTahun) {
                        foreach ($itemTahun as $bulan => $itemBulan) {
                            $result['61']['tahun'][$tahun][$bulan]['volume'] += $itemBulan['volume'];
                            $result['61']['tahun'][$tahun][$bulan]['harga_semua'] += $itemBulan['harga_semua'];
                            $result['61']['tahun'][$tahun][$bulan]['count'] += $itemBulan['count'];
                            $result['61']['tahun'][$tahun][$bulan]['harga'] = $result[61]['tahun'][$tahun][$bulan]['harga_semua'] / $result['61']['tahun'][$tahun][$bulan]['count'];
                        }
                    }
                } elseif ($item['id'] == '36') {
                    foreach ($item['tahun'] as $tahun => $itemTahun) {
                        foreach ($itemTahun as $bulan => $itemBulan) {
                            $result['31']['tahun'][$tahun][$bulan]['volume'] += $itemBulan['volume'];
                            $result['31']['tahun'][$tahun][$bulan]['harga_semua'] += $itemBulan['harga_semua'];
                            $result['31']['tahun'][$tahun][$bulan]['count'] += $itemBulan['count'];
                            $result['31']['tahun'][$tahun][$bulan]['harga'] = $result[31]['tahun'][$tahun][$bulan]['harga_semua'] / $result['31']['tahun'][$tahun][$bulan]['count'];
                        }
                    }
                }
            }

            unset($result[18]);
            unset($result[63]);
            unset($result[36]);
        }
         */
        foreach ($result as $item) {
            if (!isset($item['tahun'])) {
                unset($result[$item['id']]);
            }
        }

        unset($result[null]);

        foreach ($result as $item) {
            for ($tahun = $this->tahun_awal; $tahun <= $this->tahun_akhir; $tahun++) {
                $bulan_mulai = 1;
                $bulan_selesai = 12;

                if ($tahun == $this->tahun_awal) {
                    $bulan_mulai = $this->bulan_awal;
                }

                if ($tahun == $this->tahun_akhir) {
                    $bulan_selesai = $this->bulan_akhir;
                }

                for ($bulan = $bulan_mulai; $bulan <= $bulan_selesai; $bulan++) {
                    if (!isset($result[$item['id']]['tahun'][$tahun][$bulan]['harga'])) {
                        $result[$item['id']]['tahun'][$tahun][$bulan]['harga'] = 0;
                    }
                    if (!isset($result[$item['id']]['tahun'][$tahun][$bulan]['volume'])) {
                        $result[$item['id']]['tahun'][$tahun][$bulan]['volume'] = 0;
                    }
                    if (!isset($result[$item['id']]['tahun'][$tahun][$bulan]['count'])) {
                        $result[$item['id']]['tahun'][$tahun][$bulan]['count'] = 0;
                    }
                }
            }
        }
        //print_r($result);
        return $result;

    }
}
