// Centralized API Base URL configuration (reads from Vite env variable with local fallback)
export const API_BASE_URL =
  import.meta.env?.VITE_API_BASE_URL || 'http://127.0.0.1:8000/api';
