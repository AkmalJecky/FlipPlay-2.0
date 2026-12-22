// Centralized API Base URL configuration (reads from Vite env variable with local fallback)
export const API_BASE_URL =
  import.meta.env?.VITE_API_BASE_URL || 'https://flipplay-20-production.up.railway.app/api';
