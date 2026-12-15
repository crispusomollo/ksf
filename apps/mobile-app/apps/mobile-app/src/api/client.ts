import axios from 'axios';
import * as SecureStore from 'expo-secure-store';

// Replace with your machine's LAN IP (e.g., http://192.168.1) when testing on a physical phone
export const API_BASE_URL = 'http://10.0.2';

export const apiClient = axios.create({
    baseURL: API_BASE_URL,
    headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
    },
    timeout: 15000,
});

apiClient.interceptors.request.use(async (config) => {
    const token = await SecureStore.getItemAsync('auth_token');
    if (token) {
        config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
});

export const AuthService = {
    async login(email: string, password: string, deviceName: string) {
        const { data } = await apiClient.post('/auth/login', {
            email,
            password,
            device_name: deviceName,
        });
        await SecureStore.setItemAsync('auth_token', data.token);
        return data;
    },

    async me() {
        const { data } = await apiClient.get('/auth/me');
        return data.user;
    },

    async logout() {
        try {
            await apiClient.post('/auth/logout');
        } finally {
            await SecureStore.deleteItemAsync('auth_token');
        }
    },
};

