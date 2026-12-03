<template>
  <div>
    <q-banner v-if="pakaiJadwalTerakhir" dense rounded class="bg-grey-2 text-grey-8 q-mb-sm">
      <template v-slot:avatar>
        <q-icon name="event_busy" color="green-7" />
      </template>
      Belum ada kegiatan lain mendatang. Berikut kegiatan terakhir yang sudah berjalan.
    </q-banner>
     <q-table
      :title="pakaiJadwalTerakhir ? 'Kegiatan Lain Terakhir' : 'Peminjaman Kegiatan Lain'"
      :rows="rows"
      :columns="columns"
      :pagination="pagination"
      :loading="loading"
      row-key="id"
      no-data-label="Belum ada peminjaman kegiatan lain."
      dense
      flat
    >
    <template v-slot:loading>
    <q-inner-loading showing>
        <q-spinner-ios size="30px" color="green-7" />
    </q-inner-loading>
     </template>
     <template v-slot:body-cell-tgl="props">
        <q-td :props="props">
             {{day(props.row.tgl)}}, {{dateTime(props.row.tgl)}}
        </q-td>
     </template>   
     </q-table>
  </div>
</template>

<script>
import { computed, onMounted, ref } from 'vue'
import axios from 'axios'
import moment from "moment";
import "moment/locale/id";
moment.locale("id");
export default {
props: {
  mendatang: { type: Boolean, default: false },
  batas: { type: Number, default: 10 },
  // Jumlah kegiatan lampau yang ditampilkan bila belum ada kegiatan mendatang.
  batasTerakhir: { type: Number, default: 5 },
},
setup(props){
    const columns=[
         { name: 'tgl', align: 'left', label: 'TANGGAL PEMINJAMAN', field: 'calories', sortable: true },
         { name: 'mulai', align: 'left', label: 'JAM MULAI', field: 'mulai', sortable: true },
         { name: 'selesai', align: 'left', label: 'JAM SELESAI', field: 'selesai', sortable: true },
         { name: 'kegiatan', align: 'left', label: 'KEGIATAN', field: 'kegiatan', sortable: true },
    ]
    const rows=ref([])
    const loading=ref(false)
    const pagination = ref({ rowsPerPage: 15 })
    const dateTime=(value)=>{
        return moment(value).format('ll');
    }
    const day=(value)=>{
        return moment(value).format('dddd');
    }
    function getDataLain(){
        loading.value=true
        axios.get('/pinjamlain').then((response)=>{
            setTimeout(()=>{
                loading.value=false
                rows.value=response.data
            },1000)
            
        }).catch(()=>{
            loading.value=false
        })
    }
    onMounted(()=>{
        getDataLain()
    })
    const jadwalMendatang = computed(() => {
      const hariIni = moment().format('YYYY-MM-DD')
      return (rows.value || [])
        .filter((row) => (row.tgl || '') >= hariIni)
        .sort((a, b) => String(a.tgl || '').localeCompare(String(b.tgl || '')) || String(a.mulai || '').localeCompare(String(b.mulai || '')))
        .slice(0, props.batas)
    })
    const pakaiJadwalTerakhir = computed(() =>
      props.mendatang && !loading.value && jadwalMendatang.value.length === 0 && (rows.value || []).length > 0
    )
    const tampilRows = computed(() => {
      const list = rows.value || []
      if (!props.mendatang) return list
      if (!pakaiJadwalTerakhir.value) return jadwalMendatang.value
      return [...list]
        .sort((a, b) => String(b.tgl || '').localeCompare(String(a.tgl || '')) || String(b.mulai || '').localeCompare(String(a.mulai || '')))
        .slice(0, props.batasTerakhir)
    })
    return{
        columns,
        rows: tampilRows,
        pakaiJadwalTerakhir,
        loading,
        pagination,
        dateTime,
        day,
    }
}
}
</script>

<style>

</style>
