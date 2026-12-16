import axios from 'axios';

export const API_BASE = import.meta.env.VITE_API_BASE || 'http://sistempelatihanyanglain.test/api/v1';
export const ANALYTICS_BASE = import.meta.env.VITE_ANALYTICS_BASE || 'http://127.0.0.1:8001';

const api = axios.create({
  baseURL: API_BASE,
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
});

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('simpel_internal_token');
  const activeAssignment = localStorage.getItem('simpel_active_assignment');

  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  if (activeAssignment) {
    config.headers['X-Active-Assignment'] = activeAssignment;
  }

  return config;
});

api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 401) {
      localStorage.removeItem('simpel_internal_token');
      localStorage.removeItem('simpel_active_assignment');
    }
    return Promise.reject(error);
  }
);

export default api;
