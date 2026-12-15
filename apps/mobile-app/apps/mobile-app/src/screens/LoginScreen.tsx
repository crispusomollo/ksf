import React, { useState } from 'react';
import {
    ActivityIndicator,
    Alert,
    Platform,
    SafeAreaView,
    StyleSheet,
    Text,
    TextInput,
    TouchableOpacity,
    View,
} from 'react-native';
import { AuthService } from '../api/client';

interface Props {
    onAuthenticated: (user: any) => void;
}

export default function LoginScreen({ onAuthenticated }: Props) {
    const [email, setEmail] = useState('');
    const [password, setPassword] = useState('');
    const [loading, setLoading] = useState(false);

    const handleLogin = async () => {
        if (!email || !password) {
            Alert.alert('Missing Fields', 'Please enter your staff email and password.');
            return;
        }

        setLoading(true);
        try {
            const deviceName = `Mobile-${Platform.OS.toUpperCase()}`;
            const res = await AuthService.login(email.trim(), password, deviceName);
            onAuthenticated(res.user);
        } catch (err: any) {
            const msg =
                err?.response?.data?.message ||
                'Unable to reach server. Check your LAN IP and Laravel port.';
            Alert.alert('Login Failed', msg);
        } finally {
            setLoading(false);
        }
    };

    return (
        <SafeAreaView style={styles.container}>
            <View style={styles.card}>
                <Text style={styles.badge}>ENTERPRISE ECOSYSTEM</Text>
                <Text style={styles.title}>Staff & Ministry Portal</Text>
                <Text style={styles.subtitle}>
                    Sign in with your Core Enterprise credentials to access your assigned entities.
                </Text>

                <TextInput
                    style={styles.input}
                    placeholder="Work Email (e.g. chris@ksf.net)"
                    autoCapitalize="none"
                    keyboardType="email-address"
                    value={email}
                    onChangeText={setEmail}
                />

                <TextInput
                    style={styles.input}
                    placeholder="Password"
                    secureTextEntry
                    value={password}
                    onChangeText={setPassword}
                />

                <TouchableOpacity
                    style={[styles.button, loading && styles.buttonDisabled]}
                    onPress={handleLogin}
                    disabled={loading}
                >
                    {loading ? (
                        <ActivityIndicator color="#fff" />
                    ) : (
                        <Text style={styles.buttonText}>Sign In</Text>
                    )}
                </TouchableOpacity>
            </View>
        </SafeAreaView>
    );
}

const styles = StyleSheet.create({
    container: { flex: 1, backgroundColor: '#F3F4F6', justifyContent: 'center', padding: 20 },
    card: { backgroundColor: '#FFFFFF', borderRadius: 12, padding: 24, elevation: 3 },
    badge: { fontSize: 11, fontWeight: '700', color: '#4F46E5', letterSpacing: 1 },
    title: { fontSize: 22, fontWeight: '700', color: '#111827', marginTop: 6 },
    subtitle: { fontSize: 13, color: '#6B7280', marginTop: 4, marginBottom: 20 },
    input: {
        borderWidth: 1,
        borderColor: '#D1D5DB',
        borderRadius: 8,
        padding: 12,
        fontSize: 15,
        marginBottom: 14,
        backgroundColor: '#F9FAFB',
    },
    button: {
        backgroundColor: '#4F46E5',
        borderRadius: 8,
        paddingVertical: 14,
        alignItems: 'center',
        marginTop: 4,
    },
    buttonDisabled: { opacity: 0.7 },
    buttonText: { color: '#FFFFFF', fontWeight: '700', fontSize: 15 },
});

