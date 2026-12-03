<template>
  <div>
  <q-banner v-if="pakaiJadwalTerakhir" dense rounded class="bg-grey-2 text-grey-8 q-mb-sm">
    <template v-slot:avatar>
      <q-icon name="event_busy" color="green-7" />
    </template>
    Belum ada jadwal praktikum mendatang. Berikut jadwal terakhir yang sudah berjalan.
  </q-banner>
  <q-table
    :title="pakaiJadwalTerakhir ? 'Jadwal Praktikum Terakhir' : 'Jadwal Penggunaan Lab untuk Kegiatan Praktikum'"
    :rows="tampilRows"
    :columns="columns"
    :pagination="pagination"
    :loading="loading"
    row-key="id"
    no-data-label="Belum ada jadwal penggunaan lab."
    flat
    dense
    class="my-sticky-header-table"
 >
 <template v-slot:loading>
    <q-inner-loading showing>
        <q-spinner-ios size="30px" color="green-7" />
    </q-inner-loading>
  </template>
  <template v-slot:body-cell-hari="props">
    <q-td :props="props">
      {{day(props.row.tgl)}}, {{dateTime(props.row.tgl)}}
    </q-td>
  </template>
  <template v-slot:body-cell-jam="props">
    <q-td :props="props">
      {{props.row.jam}} - {{props.row.jam_selesai}} Wita
    </q-td>
  </template>
  <template v-slot:body-cell-topik="props">
    <q-td :props="props">
      {{props.row.topik}}
    </q-td>
  </template>
  <template v-slot:body-cell-kelas="props">
    <q-td :props="props">
      {{props.row.kelas}}
    </q-td>
  </template>
 </q-table>
  </div>
</template>

<script>
import { ref } from '@vue/reactivity'
import axios from 'axios'
import moment from "moment";
import "moment/locale/id";
moment.locale("id");
export default {
props: {
  mendatang: { type: Boolean, default: false },
  batas: { type: Number, default: 10 },
  // Jumlah jadwal lampau yang ditampilkan bila belum ada jadwal mendatang.
  batasTerakhir: { type: Number, default: 5 },
},
setup(){
    const columns = [
        { name: 'guru', align: 'left', label: 'Guru Mapel', field: 'peminjam', sortable: true },
        { name: 'hari', align: 'left', label: 'Hari', field: 'tgl', sortable: true },
        { name: 'jam', align: 'left', label: 'JAM', sortable: true },
        { name: 'topik', align: 'left', label: 'Topik', sortable: true },
        { name: 'kelas', align: 'left', label: 'Kelas', sortable: true },
    ]
    return{
        columns,
        pagination: ref({ rowsPerPage: 15 }),
        loading:ref(false),
        rows:ref([]),
    }
},
computed:{
    jadwalMendatang(){
      const hariIni = moment().format('YYYY-MM-DD')
      return (this.rows || [])
        .filter((row) => (row.tgl || '') >= hariIni)
        .sort((a, b) => String(a.tgl || '').localeCompare(String(b.tgl || '')) || String(a.jam || '').localeCompare(String(b.jam || '')))
        .slice(0, this.batas)
    },
    pakaiJadwalTerakhir(){
      return this.mendatang && !this.loading && this.jadwalMendatang.length === 0 && (this.rows || []).length > 0
    },
    tampilRows(){
      const list = this.rows || []
      if (!this.mendatang) return list
      if (!this.pakaiJadwalTerakhir) return this.jadwalMendatang
      return [...list]
        .sort((a, b) => String(b.tgl || '').localeCompare(String(a.tgl || '')) || String(b.jam || '').localeCompare(String(a.jam || '')))
        .slice(0, this.batasTerakhir)
    },
},
methods:{
    dateTime(value) {
      return moment(value).format('ll');
    },
    day(value) {
      return moment(value).format('dddd');
    },
    async getJadwal(){
        this.loading=true
        await axios.get("jadwals").then((response)=>{
            this.rows=response.data
        }).finally(()=>{
            setTimeout(()=>{
              this.loading=false
          },1000);
        })
    }
},
created(){
    this.getJadwal();
}
}
</script>
<style lang="sass">
.my-sticky-header-table
.q-table thead tr th
    background: rgba(200, 247, 197)
</style>
