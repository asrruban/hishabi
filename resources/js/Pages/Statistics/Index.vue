<template>
  <AppLayout>
    <div class="pa-6">
      <!-- Year/Month selector -->
      <v-card rounded="lg" class="mb-4">
        <v-card-text class="pa-3">
          <v-row dense align="center">
            <v-col cols="auto">
              <v-btn icon variant="text" @click="prevYear">
                <v-icon>mdi-chevron-left</v-icon>
              </v-btn>
            </v-col>
            <v-col cols="auto">
              <span class="text-h6 font-weight-semibold px-2">{{ selectedYear }}</span>
            </v-col>
            <v-col cols="auto">
              <v-btn icon variant="text" @click="nextYear" :disabled="selectedYear >= currentYear">
                <v-icon>mdi-chevron-right</v-icon>
              </v-btn>
            </v-col>
            <v-col>
              <v-chip-group v-model="selectedMonth" mandatory color="primary" class="ml-4">
                <v-chip
                  v-for="(m, i) in months"
                  :key="i"
                  :value="i + 1"
                  size="small"
                  filter
                >{{ m }}</v-chip>
              </v-chip-group>
            </v-col>
          </v-row>
        </v-card-text>
      </v-card>

      <!-- Monthly Bar Chart -->
      <v-card rounded="lg" class="mb-4">
        <v-card-title class="px-5 pt-4 pb-2 text-body-1 font-weight-semibold">Monthly Overview</v-card-title>
        <v-card-text class="pa-3">
          <div ref="barChartEl" style="height:280px;width:100%"></div>
        </v-card-text>
      </v-card>

      <v-row>
        <!-- Expense by Category Pie -->
        <v-col cols="12" md="6">
          <v-card rounded="lg">
            <v-card-title class="px-5 pt-4 pb-2 text-body-1 font-weight-semibold d-flex align-center">
              <v-icon color="red" size="18" class="mr-2">mdi-arrow-top-right</v-icon>
              Expenses by Category
            </v-card-title>
            <v-card-text>
              <div v-if="category_expenses.length === 0" class="text-center py-8 text-grey">
                <v-icon size="40" color="grey-lighten-2">mdi-chart-pie</v-icon>
                <div class="mt-2">No expense data</div>
              </div>
              <div v-else ref="expPieEl" style="height:260px;width:100%"></div>
            </v-card-text>
          </v-card>
        </v-col>

        <!-- Income by Category Pie -->
        <v-col cols="12" md="6">
          <v-card rounded="lg">
            <v-card-title class="px-5 pt-4 pb-2 text-body-1 font-weight-semibold d-flex align-center">
              <v-icon color="green" size="18" class="mr-2">mdi-arrow-bottom-left</v-icon>
              Income by Category
            </v-card-title>
            <v-card-text>
              <div v-if="category_income.length === 0" class="text-center py-8 text-grey">
                <v-icon size="40" color="grey-lighten-2">mdi-chart-pie</v-icon>
                <div class="mt-2">No income data</div>
              </div>
              <div v-else ref="incPieEl" style="height:260px;width:100%"></div>
            </v-card-text>
          </v-card>
        </v-col>
      </v-row>

      <!-- Category breakdown table -->
      <v-card rounded="lg" class="mt-4">
        <v-card-title class="px-5 pt-4 pb-2 text-body-1 font-weight-semibold">Category Breakdown</v-card-title>
        <v-list density="compact" class="px-2 pb-2">
          <v-list-item v-for="cat in allCategoryData" :key="cat.id" class="mb-1">
            <template #prepend>
              <div class="category-icon mr-3" :style="{ background: cat.color || '#9e9e9e' }">
                <v-icon color="white" size="16">mdi-tag-outline</v-icon>
              </div>
            </template>
            <v-list-item-title class="text-body-2">{{ cat.name }}</v-list-item-title>
            <v-list-item-subtitle class="text-caption text-capitalize">{{ cat.type }}</v-list-item-subtitle>
            <template #append>
              <span class="text-body-2 font-weight-semibold" :class="cat.type === 'income' ? 'text-success' : 'text-error'">
                {{ cat.type === 'income' ? '+' : '-' }}{{ formatAmount(cat.total) }}
              </span>
            </template>
          </v-list-item>
          <v-list-item v-if="allCategoryData.length === 0">
            <v-list-item-title class="text-center text-caption text-grey">No data for this period</v-list-item-title>
          </v-list-item>
        </v-list>
      </v-card>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, computed, watch, onMounted, nextTick } from 'vue'
import { router } from '@inertiajs/vue3'
import * as echarts from 'echarts/core'
import { BarChart, PieChart } from 'echarts/charts'
import { TitleComponent, TooltipComponent, LegendComponent, GridComponent } from 'echarts/components'
import { CanvasRenderer } from 'echarts/renderers'
import AppLayout from '@/Layouts/AppLayout.vue'

echarts.use([BarChart, PieChart, TitleComponent, TooltipComponent, LegendComponent, GridComponent, CanvasRenderer])

const props = defineProps({
  monthly_data: Array,
  category_expenses: Array,
  category_income: Array,
  year: Number,
  month: Number,
})

const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec']
const currentYear = new Date().getFullYear()
const selectedYear = ref(props.year)
const selectedMonth = ref(props.month)

const barChartEl = ref(null)
const expPieEl = ref(null)
const incPieEl = ref(null)

let barChart, expPie, incPie

function formatAmount(amount) {
  return new Intl.NumberFormat('en-US', { minimumFractionDigits: 2 }).format(parseFloat(amount) || 0)
}

const allCategoryData = computed(() => {
  const exp = props.category_expenses.map(c => ({ ...c, name: c.category?.name || 'Uncategorized', color: c.category?.color, type: 'expense' }))
  const inc = props.category_income.map(c => ({ ...c, name: c.category?.name || 'Uncategorized', color: c.category?.color, type: 'income' }))
  return [...exp, ...inc].sort((a, b) => b.total - a.total)
})

function initBarChart() {
  if (!barChartEl.value) return
  if (barChart) barChart.dispose()
  barChart = echarts.init(barChartEl.value)
  barChart.setOption({
    tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' } },
    legend: { data: ['Expense', 'Income'], bottom: 0 },
    grid: { left: 50, right: 20, top: 20, bottom: 40 },
    xAxis: { type: 'category', data: months, axisLine: { show: false }, axisTick: { show: false } },
    yAxis: { type: 'value', axisLine: { show: false }, splitLine: { lineStyle: { color: '#f0f0f0' } } },
    series: [
      {
        name: 'Expense', type: 'bar', barMaxWidth: 20, itemStyle: { color: '#ef5350', borderRadius: [4,4,0,0] },
        data: props.monthly_data.map(m => m.expense),
      },
      {
        name: 'Income', type: 'bar', barMaxWidth: 20, itemStyle: { color: '#66bb6a', borderRadius: [4,4,0,0] },
        data: props.monthly_data.map(m => m.income),
      },
    ],
  })
}

function initPieCharts() {
  if (expPieEl.value && props.category_expenses.length > 0) {
    if (expPie) expPie.dispose()
    expPie = echarts.init(expPieEl.value)
    expPie.setOption({
      tooltip: { trigger: 'item', formatter: '{b}: {c} ({d}%)' },
      legend: { orient: 'vertical', right: 10, top: 'center', textStyle: { fontSize: 12 } },
      series: [{
        type: 'pie', radius: ['40%', '70%'], center: ['40%', '50%'],
        data: props.category_expenses.map(c => ({
          name: c.category?.name || 'Uncategorized',
          value: parseFloat(c.total),
          itemStyle: { color: c.category?.color || '#9e9e9e' }
        })),
        label: { show: false },
      }],
    })
  }

  if (incPieEl.value && props.category_income.length > 0) {
    if (incPie) incPie.dispose()
    incPie = echarts.init(incPieEl.value)
    incPie.setOption({
      tooltip: { trigger: 'item', formatter: '{b}: {c} ({d}%)' },
      legend: { orient: 'vertical', right: 10, top: 'center', textStyle: { fontSize: 12 } },
      series: [{
        type: 'pie', radius: ['40%', '70%'], center: ['40%', '50%'],
        data: props.category_income.map(c => ({
          name: c.category?.name || 'Uncategorized',
          value: parseFloat(c.total),
          itemStyle: { color: c.category?.color || '#66bb6a' }
        })),
        label: { show: false },
      }],
    })
  }
}

onMounted(() => {
  nextTick(() => { initBarChart(); initPieCharts() })
  window.addEventListener('resize', () => { barChart?.resize(); expPie?.resize(); incPie?.resize() })
})

watch([selectedYear, selectedMonth], () => {
  router.get('/statistics', { year: selectedYear.value, month: selectedMonth.value }, {
    preserveState: false,
    onSuccess: () => nextTick(() => { initBarChart(); initPieCharts() })
  })
})

function prevYear() { if (selectedYear.value > 2000) selectedYear.value-- }
function nextYear() { if (selectedYear.value < currentYear) selectedYear.value++ }
</script>
