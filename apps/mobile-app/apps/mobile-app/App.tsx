import React, { useEffect, useState } from 'react';
import { ActivityIndicator, View } from 'react-native';
import { AuthService } from './src/api/client';
import HomeScreen from './src/screens/HomeScreen';
import LoginScreen from './src/screens/LoginScreen';

export default function App() {
    const [user, setUser] = useState<any>(null);
    const [booting, setBooting] = useState(true);

    useEffect(() => {
        AuthService.me()
            .then((profile) => setUser(profile))
            .catch(() => setUser(null))
            .finally(() => setBooting(false));
    }, []);

    if (booting) {
        return (
            <View style={{ flex: 1, justifyContent: 'center', alignItems: 'center' }}>
                <ActivityIndicator size="large" color="#4F46E5" />
            </View>
        );
    }

    if (!user) {
        return <LoginScreen onAuthenticated={setUser} />;
    }

    return <HomeScreen user={user} onLogout={() => setUser(null)} />;
}

