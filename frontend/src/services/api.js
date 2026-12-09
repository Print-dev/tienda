import axios from 'axios'

const backendUrl = (import.meta.env.VITE_BACKEND_URL || '').replace(/\/$/, '')
const apiBaseUrl = import.meta.env.DEV
    ? '/api/v1'
    : `${(import.meta.env.VITE_API_URL || '/api').replace(/\/$/, '')}/v1`

const api = axios.create({
    baseURL: apiBaseUrl,
    withCredentials: true,
    withXSRFToken: true,
    headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    },
})

export function fetchCsrfCookie() {
    const csrfUrl = import.meta.env.DEV ? '/sanctum/csrf-cookie' : `${backendUrl}/sanctum/csrf-cookie`
    return axios.get(csrfUrl, {
        withCredentials: true,
        headers: { Accept: 'application/json' },
    })
}

api.interceptors.response.use((response) => response, async (error) => {
    const request = error.config
    if (error.response?.status !== 419 || !request || request._csrfRetried) {
        return Promise.reject(error)
    }

    request._csrfRetried = true
    try {
        await fetchCsrfCookie()
        return api.request(request)
    } catch {
        return Promise.reject(error)
    }
})

export default api
