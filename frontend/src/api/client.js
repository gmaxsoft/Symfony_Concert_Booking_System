import axios from 'axios'

const client = axios.create({
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
})

function collection(data) {
  if (Array.isArray(data)) {
    return data
  }

  return data?.['hydra:member'] ?? data?.member ?? []
}

export async function fetchConcerts() {
  const { data } = await client.get('/api/concerts')
  return collection(data)
}

export async function fetchSeats(concertIri) {
  const { data } = await client.get('/api/seats', {
    params: { concert: concertIri },
  })
  return collection(data)
}

export async function createReservation(seatIri, userEmail) {
  const { data } = await client.post('/api/reservations', {
    seat: seatIri,
    userEmail,
  })
  return data
}

export async function payReservation(id) {
  const { data } = await client.post(`/api/reservations/${id}/pay`)
  return data
}

export function ticketPdfUrl(id) {
  return `/api/reservations/${id}/ticket.pdf`
}
