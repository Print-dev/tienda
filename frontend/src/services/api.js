import axios from "axios";

const backendUrl = import.meta.env.VITE_BACKEND_URL

const api = axios.create({
    baseURL: `${backendUrl}/api/v1`,
    withCredentials: true,   // envía y recibe cookies entre orígenes
    // AXIOS NO COPIA LA COOKIE POR 
    withXSRFToken: true,     // copia la cookie XSRF-TOKEN (del navegador) al header X-XSRF-TOKEN
    headers: {
        "Accept": 'application/json',
         'X-Requested-With': 'XMLHttpRequest'
    }
})

// La cookie CSRF se pide fuera de /api
// el navegador recibe una cookie en esa respuesta.
export function fetchCsrfCookie() {
    return api.get('/sanctum/csrf-cookie', { baseURL: backendUrl })
}

// agregamos interceptores de peticion
api.interceptors.request.use(
    config => {
        console.log('Enviando petición:', config.url)        
        return config
    }
)

api.interceptors.response.use(
    (response) => response,
    (error) => {
        /* const url = error.config?.url
        const isAuthRequest = url === '/login' || url === '/me'

        // Sesión expirada en medio del uso
        if (error.response?.status === 401 && !isAuthRequest) {
            window.location.assign('/login')
        } */

        return Promise.reject(error)
    }
)

export default api;