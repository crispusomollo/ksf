import React, { useState } from 'react';
import {
    ActivityIndicator,
    Alert,
    SafeAreaView,
    ScrollView,
    StyleSheet,
    Text,
    TouchableOpacity,
    View,
} from 'react-native';
import { apiClient, AuthService } from '../api/client';

interface Props {
    user: any;
    onLogout: () => void;
}

const ENTITY_ENDPOINTS: Record<string, string> = {
    CHURCH: '/church/overview',
    PRAYER_MTN: '/prayer-mountain/overview',
    MEDIA: '/media/overview',
    SACCO: '/sacco/overview',
};

export default function HomeScreen({ user, onLogout }: Props) {
    const [selectedCode, setSelectedCode] = useState<string | null>(null);
    const [domainData, setDomainData] = useState<any>(null);
    const [loading, setLoading] = useState(false);

    const loadEntityOverview = async (code: string) => {
        setSelectedCode(code);
        const endpoint = ENTITY_ENDPOINTS[code];
        if (!endpoint) {
            setDomainData({ message: `${code} mobile endpoints ready for next sprint.` });
            return;
        }

        setLoading(true);
        try {
            const { data } = await apiClient.get(endpoint);
            setDomainData(data);
        } catch (err: any) {
            Alert.alert('Access Notice', err?.response?.data?.message || 'Could not fetch domain data.');
        } finally {
            setLoading(false);
        }
    };

    const handleLogout = async () => {
        await AuthService.logout();
        onLogout();
    };

    return (
        <SafeAreaView style={styles.container}>
            <ScrollView contentContainerStyle={styles.scroll}>
                {/* Header */}
                <View style={styles.header}>
                    <View>
                        <Text style={styles.greeting}>Welcome, {user.name}</Text>
                        <Text style={styles.roleTag}>
                            {user.is_group_admin ? 'GROUP ADMIN (ALL ENTITIES)' : 'ENTITY-SCOPED STAFF'}
                        </Text>
                    </View>
                    <TouchableOpacity onPress={handleLogout} style={styles.logoutBtn}>
                        <Text style={styles.logoutText}>Sign Out</Text>
                    </TouchableOpacity>
                </View>

                {/* Accessible Entities List */}
                <Text style={styles.sectionTitle}>Your Permitted Entities</Text>
                <View style={styles.grid}>
                    {user.accessible_entities?.map((ent: any) => (
                        <TouchableOpacity
                            key={ent.id}
                            style={[
                                styles.entityCard,
                                selectedCode === ent.code && styles.entityCardActive,
                            ]}
                            onPress={() => loadEntityOverview(ent.code)}
                        >
                            <Text style={styles.entityCode}>{ent.code}</Text>
                            <Text style={styles.entityName}>{ent.name}</Text>
                        </TouchableOpacity>
                    ))}
                </View>

                {/* Live Domain API Preview */}
                {selectedCode && (
                    <View style={styles.previewBox}>
                        <Text style={styles.previewTitle}>{selectedCode} Live API Snapshot</Text>
                        {loading ? (
                            <ActivityIndicator color="#4F46E5" style={{ marginVertical: 16 }} />
                        ) : (
                            <Text style={styles.jsonText}>
                                {JSON.stringify(domainData, null, 2)}
                            </Text>
                        )}
                    </View>
                )}
            </ScrollView>
        </SafeAreaView>
    );
}

const styles = StyleSheet.create({
    container: { flex: 1, backgroundColor: '#F3F4F6' },
    scroll: { padding: 18 },
    header: {
        flexDirection: 'row',
        justifyContent: 'space-between',
        alignItems: 'center',
        backgroundColor: '#FFFFFF',
        padding: 16,
        borderRadius: 12,
        marginBottom: 18,
    },
    greeting: { fontSize: 17, fontWeight: '700', color: '#111827' },
    roleTag: { fontSize: 11, fontWeight: '700', color: '#059669', marginTop: 2 },
    logoutBtn: { backgroundColor: '#FEE2E2', paddingHorizontal: 12, paddingVertical: 8, borderRadius: 8 },
    logoutText: { color: '#B91C1C', fontWeight: '600', fontSize: 12 },
    sectionTitle: { fontSize: 13, fontWeight: '700', color: '#4B5563', marginBottom: 10, textTransform: 'uppercase' },
    grid: { gap: 10 },
    entityCard: {
        backgroundColor: '#FFFFFF',
        padding: 15,
        borderRadius: 10,
        borderWidth: 1,
        borderColor: '#E5E7EB',
    },
    entityCardActive: { borderColor: '#4F46E5', backgroundColor: '#EEF2FF' },
    entityCode: { fontSize: 11, fontWeight: '800', color: '#4F46E5' },
    entityName: { fontSize: 15, fontWeight: '600', color: '#111827', marginTop: 2 },
    previewBox: {
        marginTop: 18,
        backgroundColor: '#111827',
        borderRadius: 10,
        padding: 14,
    },
    previewTitle: { color: '#34D399', fontWeight: '700', fontSize: 13, marginBottom: 8 },
    jsonText: { color: '#E5E7EB', fontFamily: 'monospace', fontSize: 11 },
});

