<script setup>
import { computed, onUnmounted, ref, watch } from 'vue'
import {
  createReservation,
  fetchConcerts,
  fetchSeats,
  payReservation,
  ticketPdfUrl,
} from '../api/client'

const step = ref('1')
const loading = ref(false)
const error = ref('')
const concerts = ref([])
const selectedConcert = ref(null)
const seats = ref([])
/** @type {import('vue').Ref<string[]>} */
const selectedSeatIris = ref([])
const email = ref('')
/** @type {import('vue').Ref<Record<string, unknown>[]>} */
const reservations = ref([])
const remainingSec = ref(null)

let timerId = null

function clearTimer() {
  if (timerId !== null) {
    clearInterval(timerId)
    timerId = null
  }
  remainingSec.value = null
}

function minExpiresAtIso(list) {
  if (!list.length) {
    return null
  }
  let min = null
  for (const r of list) {
    const raw = r?.expiresAt
    if (!raw) {
      continue
    }
    const t = new Date(String(raw)).getTime()
    if (Number.isNaN(t)) {
      continue
    }
    if (min === null || t < min) {
      min = t
    }
  }

  return min === null ? null : new Date(min).toISOString()
}

function startTimer(iso) {
  clearTimer()
  if (!iso) {
    return
  }
  const end = new Date(iso).getTime()
  const tick = () => {
    const s = Math.max(0, Math.floor((end - Date.now()) / 1000))
    remainingSec.value = s
    if (s <= 0) {
      clearTimer()
    }
  }
  tick()
  timerId = setInterval(tick, 1000)
}

onUnmounted(() => {
  clearTimer()
})

function resourceIri(resource, collection) {
  if (resource['@id']) {
    return resource['@id']
  }
  if (resource.id != null) {
    return `/api/${collection}/${resource.id}`
  }

  return null
}

const concertItems = computed(() =>
  concerts.value.map((c) => ({
    title: c.title,
    subtitle: `${c.date ?? ''} · ${c.location ?? ''}`,
    value: resourceIri(c, 'concerts'),
    raw: c,
  })),
)

const sortedSeats = computed(() => {
  const list = [...seats.value]
  list.sort((a, b) => {
    const ra = String(a.row ?? '')
    const rb = String(b.row ?? '')
    if (ra !== rb) {
      return ra.localeCompare(rb)
    }

    return (a.number ?? 0) - (b.number ?? 0)
  })

  return list
})

/** Rzędy jak w kinie: A najbliżej sceny, potem B, C… */
const seatsByRow = computed(() => {
  const map = new Map()
  for (const s of sortedSeats.value) {
    const r = String(s.row ?? '')
    if (!map.has(r)) {
      map.set(r, [])
    }
    map.get(r).push(s)
  }
  const keys = [...map.keys()].sort((a, b) => a.localeCompare(b, undefined, { sensitivity: 'base' }))

  return keys.map((row) => ({ row, seats: map.get(row) ?? [] }))
})

/** Indeks miejsca, przed którym rysujemy „przejście” między blokami (środek rzędu). */
function aisleSplitIndex(seatCount) {
  if (seatCount <= 1) {
    return -1
  }

  return Math.floor(seatCount / 2)
}

function seatIri(seat) {
  return resourceIri(seat, 'seats')
}

function reservationSeatIri(r) {
  const s = r?.seat
  if (typeof s === 'string') {
    return s
  }
  if (s && typeof s === 'object') {
    return seatIri(s)
  }

  return null
}

const mySeatIris = computed(() => {
  const set = new Set()
  for (const r of reservations.value) {
    const iri = reservationSeatIri(r)
    if (iri) {
      set.add(iri)
    }
  }

  return set
})

function seatLabelFromIri(iri) {
  const seat = sortedSeats.value.find((s) => seatIri(s) === iri)
  if (!seat) {
    return iri ?? '—'
  }

  return `${seat.row}${seat.number}`
}

function seatLabelFromReservation(r) {
  const iri = reservationSeatIri(r)
  if (!iri) {
    return '—'
  }

  return seatLabelFromIri(iri)
}

function seatColor(seat) {
  const iri = seatIri(seat)
  if (mySeatIris.value.has(iri)) {
    return 'warning'
  }
  if (selectedSeatIris.value.includes(iri) && step.value === '1') {
    return 'warning'
  }
  const st = String(seat.status ?? '').toLowerCase()
  if (st === 'available') {
    return 'success'
  }

  return 'error'
}

function formatCountdown(sec) {
  if (sec === null) {
    return '—'
  }
  const m = Math.floor(sec / 60)
  const s = sec % 60

  return `${m}:${String(s).padStart(2, '0')}`
}

const hasPendingReservation = computed(() =>
  reservations.value.some((r) => String(r.status ?? '').toLowerCase() === 'pending'),
)

const allPaid = computed(() =>
  reservations.value.length > 0 &&
    reservations.value.every((r) => String(r.status ?? '').toLowerCase() === 'paid'),
)

async function loadConcerts() {
  loading.value = true
  error.value = ''
  try {
    concerts.value = await fetchConcerts()
  } catch (e) {
    error.value = e?.response?.data?.detail ?? e?.message ?? 'Failed to load concerts'
  } finally {
    loading.value = false
  }
}

async function loadSeats(concertIri) {
  if (!concertIri) {
    seats.value = []

    return
  }
  loading.value = true
  error.value = ''
  try {
    seats.value = await fetchSeats(concertIri)
  } catch (e) {
    error.value = e?.response?.data?.detail ?? e?.message ?? 'Failed to load seats'
  } finally {
    loading.value = false
  }
}

watch(selectedConcert, (iri) => {
  selectedSeatIris.value = []
  loadSeats(iri)
})

function parseApiError(e) {
  return (
    e?.response?.data?.['hydra:description'] ??
    e?.response?.data?.error ??
    e?.response?.data?.detail ??
    e?.message ??
    'Booking failed'
  )
}

async function submitReservation() {
  if (selectedSeatIris.value.length === 0 || !email.value) {
    return
  }
  loading.value = true
  error.value = ''
  const list = []
  try {
    for (const iri of selectedSeatIris.value) {
      const r = await createReservation(iri, email.value)
      list.push(r)
    }
    reservations.value = list
    startTimer(minExpiresAtIso(list))
    step.value = '3'
  } catch (e) {
    if (list.length > 0) {
      reservations.value = list
      startTimer(minExpiresAtIso(list))
      step.value = '3'
      error.value = `${parseApiError(e)} (część miejsc została zarezerwowana — sprawdź podsumowanie).`
    } else {
      error.value = parseApiError(e)
    }
  } finally {
    loading.value = false
  }
}

async function payAllPending() {
  if (!reservations.value.length) {
    return
  }
  loading.value = true
  error.value = ''
  try {
    const next = [...reservations.value]
    for (let i = 0; i < next.length; i += 1) {
      if (String(next[i].status ?? '').toLowerCase() !== 'pending') {
        continue
      }
      const paid = await payReservation(next[i].id)
      next[i] = { ...next[i], ...paid, status: paid.status }
    }
    reservations.value = next
  } catch (e) {
    error.value =
      e?.response?.data?.error ??
      e?.response?.data?.detail ??
      e?.message ??
      'Payment failed'
  } finally {
    loading.value = false
  }
}

function openPdf(id) {
  window.open(ticketPdfUrl(id), '_blank', 'noopener,noreferrer')
}

function openAllPdfs() {
  for (const r of reservations.value) {
    if (String(r.status ?? '').toLowerCase() === 'paid' && r.id != null) {
      openPdf(r.id)
    }
  }
}

loadConcerts()
</script>

<template>
  <div>
    <v-alert v-if="error" class="mb-4" type="error" variant="tonal" closable @click:close="error = ''">
      {{ error }}
    </v-alert>

    <v-stepper v-model="step" alt-labels class="elevation-2 rounded-lg">
      <v-stepper-header>
        <v-stepper-item title="Seats" value="1" />
        <v-divider />
        <v-stepper-item title="Your details" value="2" />
        <v-divider />
        <v-stepper-item title="Summary" value="3" />
      </v-stepper-header>

      <v-stepper-window>
        <v-stepper-window-item value="1">
          <v-card flat>
            <v-card-text>
              <v-select
                v-model="selectedConcert"
                :items="concertItems"
                :loading="loading"
                item-title="title"
                item-value="value"
                label="Concert"
                variant="outlined"
                clearable
              />
              <p class="text-caption text-medium-emphasis mb-2">
                Klikaj miejsca (wiele naraz). Zielone: wolne · Czerwone: zajęte · Żółte: wybór / rezerwacja. Rząd
                <strong>A</strong> jest najbliżej sceny.
              </p>
              <div class="cinema-plan overflow-x-auto pb-2">
                <v-item-group v-model="selectedSeatIris" multiple class="cinema-item-group">
                  <div class="stage-bar text-center mb-1">Scena</div>
                  <p class="text-caption text-center text-medium-emphasis mb-3">
                    Widzowie patrzą w stronę sceny · pierwszy rząd to <strong>A</strong>
                  </p>
                  <div
                    v-for="group in seatsByRow"
                    :key="group.row"
                    class="cinema-row d-flex align-center justify-center flex-nowrap ga-2 mb-1"
                  >
                    <span class="row-label text-caption font-weight-bold text-medium-emphasis">{{ group.row }}</span>
                    <div class="d-flex align-center flex-nowrap ga-1">
                      <template v-for="(seat, idx) in group.seats" :key="seatIri(seat)">
                        <div
                          v-if="idx === aisleSplitIndex(group.seats.length)"
                          class="aisle-gap"
                          aria-hidden="true"
                        />
                        <v-item v-slot="{ isSelected, toggle }" :value="seatIri(seat)">
                          <v-btn
                            :active="isSelected"
                            :color="seatColor(seat)"
                            class="seat-btn text-white"
                            size="x-small"
                            min-width="28"
                            variant="flat"
                            :disabled="String(seat.status ?? '').toLowerCase() !== 'available'"
                            @click="toggle"
                          >
                            {{ seat.number }}
                          </v-btn>
                        </v-item>
                      </template>
                    </div>
                  </div>
                </v-item-group>
              </div>
              <p v-if="selectedSeatIris.length" class="text-caption mt-2">
                Wybrano: {{ selectedSeatIris.length }} {{ selectedSeatIris.length === 1 ? 'miejsce' : 'miejsc' }}
              </p>
            </v-card-text>
            <v-card-actions>
              <v-spacer />
              <v-btn
                color="primary"
                :disabled="selectedSeatIris.length === 0"
                variant="flat"
                @click="step = '2'"
              >
                Next
              </v-btn>
            </v-card-actions>
          </v-card>
        </v-stepper-window-item>

        <v-stepper-window-item value="2">
          <v-card flat>
            <v-card-text>
              <p class="text-body-2 mb-3">
                Rezerwacja {{ selectedSeatIris.length }}
                {{ selectedSeatIris.length === 1 ? 'miejsca' : 'miejsc' }} na ten sam e-mail.
              </p>
              <v-text-field
                v-model="email"
                label="Email"
                type="email"
                variant="outlined"
                autocomplete="email"
              />
            </v-card-text>
            <v-card-actions>
              <v-btn variant="text" @click="step = '1'">Back</v-btn>
              <v-spacer />
              <v-btn
                color="primary"
                :disabled="!email"
                :loading="loading"
                variant="flat"
                @click="submitReservation"
              >
                Reserve (10 min hold)
              </v-btn>
            </v-card-actions>
          </v-card>
        </v-stepper-window-item>

        <v-stepper-window-item value="3">
          <v-card flat>
            <v-card-text>
              <v-row dense>
                <v-col cols="12">
                  <div class="text-h6 mb-2">Rezerwacje</div>
                  <v-list v-if="reservations.length" density="compact" lines="two">
                    <v-list-item v-for="r in reservations" :key="r.id">
                      <v-list-item-title>Miejsce {{ seatLabelFromReservation(r) }}</v-list-item-title>
                      <v-list-item-subtitle>
                        ID {{ r.id }} · {{ r.status }}
                        <span v-if="r.ticketCode"> · kod: {{ r.ticketCode }}</span>
                      </v-list-item-subtitle>
                      <template #append>
                        <v-btn
                          v-if="String(r.status).toLowerCase() === 'paid'"
                          color="primary"
                          size="small"
                          variant="tonal"
                          @click="openPdf(r.id)"
                        >
                          PDF
                        </v-btn>
                      </template>
                    </v-list-item>
                  </v-list>
                </v-col>
                <v-col cols="12">
                  <div v-if="reservations[0]"><strong>Email:</strong> {{ reservations[0].userEmail }}</div>
                  <v-chip class="mt-2" color="warning" variant="flat">
                    Time left: {{ formatCountdown(remainingSec) }}
                  </v-chip>
                </v-col>
              </v-row>
            </v-card-text>
            <v-card-actions class="flex-wrap ga-2">
              <v-spacer />
              <v-btn
                color="secondary"
                :disabled="!hasPendingReservation"
                :loading="loading"
                variant="flat"
                @click="payAllPending"
              >
                Pay all (demo)
              </v-btn>
              <v-btn
                v-if="allPaid && reservations.length > 1"
                color="primary"
                variant="tonal"
                @click="openAllPdfs"
              >
                Open all PDFs
              </v-btn>
            </v-card-actions>
          </v-card>
        </v-stepper-window-item>
      </v-stepper-window>
    </v-stepper>
  </div>
</template>

<style scoped>
.cinema-plan {
  max-width: 100%;
}

.stage-bar {
  padding: 0.75rem 1rem;
  border-radius: 6px;
  font-weight: 600;
  letter-spacing: 0.2em;
  font-size: 0.75rem;
  color: rgba(255, 255, 255, 0.95);
  background: linear-gradient(180deg, #5c6bc0 0%, #3949ab 55%, #1a237e 100%);
  box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.2), 0 2px 8px rgba(0, 0, 0, 0.2);
  border: 1px solid rgba(0, 0, 0, 0.15);
}

.row-label {
  flex: 0 0 1.25rem;
  text-align: center;
}

.aisle-gap {
  width: 1.25rem;
  min-width: 1.25rem;
  height: 1px;
}

.cinema-row {
  min-height: 32px;
}

.seat-btn {
  font-size: 0.65rem !important;
}
</style>
