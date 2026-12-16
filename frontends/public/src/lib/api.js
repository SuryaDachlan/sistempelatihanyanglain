import axios from 'axios';

export const API_BASE = import.meta.env.VITE_API_BASE || 'http://sistempelatihanyanglain.test/api/v1';

const publicApi = axios.create({
  baseURL: API_BASE,
  headers: {
    Accept: 'application/json',
  },
});

publicApi.interceptors.request.use((config) => {
  const token = localStorage.getItem('simpel_public_token');
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

publicApi.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 401) {
      localStorage.removeItem('simpel_public_token');
    }
    return Promise.reject(error);
  }
);

export default publicApi;
