import React, { useEffect, useState } from 'react';
import {
    ActivityIndicator,
    Alert,
    SafeAreaView,
    ScrollView,
    StyleSheet,
    Text,
    TextInput,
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

const formatKES = (val: any) =>
    `KES ${Number(val || 0).toLocaleString('en-KE', { minimumFractionDigits: 2 })}`;

export default function HomeScreen({ user, onLogout }: Props) {
    const [tab, setTab] = useState<'entities' | 'approvals' | 'collect'>('entities');

    // Entities Tab State
    const [selectedCode, setSelectedCode] = useState<string | null>(null);
    const [domainData, setDomainData] = useState<any>(null);
    const [loading, setLoading] = useState(false);

    // Approvals Tab State
    const [approvals, setApprovals] = useState<{ loans: any[]; requisitions: any[]; payroll_runs: any[] }>({
        loans: [],
        requisitions: [],
        payroll_runs: [],
    });
    const [loadingApprovals, setLoadingApprovals] = useState(false);

    // Field Collections State
    const [lookups, setLookups] = useState<{ congregations: any[]; sacco_members: any[] }>({
        congregations: [],
        sacco_members: [],
    });
    const [collectType, setCollectType] = useState<'church' | 'sacco'>('church');
    const [amount, setAmount] = useState('');
    const [reference, setReference] = useState(`MOB-${Date.now().toString().slice(-6)}`);
    const [submitting, setSubmitting] = useState(false);

    const loadEntityOverview = async (code: string) => {
        setSelectedCode(code);
        const endpoint = ENTITY_ENDPOINTS[code];
        if (!endpoint) {
            setDomainData({ message: `${code} mobile snapshot ready.` });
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

    const fetchApprovals = async () => {
        setLoadingApprovals(true);
        try {
            const { data } = await apiClient.get('/mobile/approvals');
            setApprovals(data);
        } catch {
            // Ignore if user lacks approval permissions
        } finally {
            setLoadingApprovals(false);
        }
    };

    const fetchLookups = async () => {
        try {
            const { data } = await apiClient.get('/mobile/field/lookups');
            setLookups(data);
        } catch {
            // Ignore if unavailable
        }
    };

    useEffect(() => {
        if (tab === 'approvals') fetchApprovals();
        if (tab === 'collect') fetchLookups();
    }, [tab]);

    const handleApprove = async (url: string) => {
        try {
            const { data } = await apiClient.post(url);
            Alert.alert('Approved & Audited', data.message);
            fetchApprovals();
        } catch (err: any) {
            Alert.alert('Approval Failed', err?.response?.data?.message || 'Action unauthorized.');
        }
    };

    const handleFieldSubmit = async () => {
        if (!amount || Number(amount) <= 0) {
            Alert.alert('Invalid Amount', 'Enter an amount greater than 0.');
            return;
        }
        setSubmitting(true);
        try {
            if (collectType === 'church') {
                const congId = lookups.congregations[0]?.id;
                if (!congId) throw new Error('No active congregation found.');
                await apiClient.post('/mobile/field/church-giving', {
                    congregation_id: congId,
                    reference_number: reference,
                    category: 'tithe',
                    payment_method: 'mpesa',
                    amount: Number(amount),
                });
            } else {
                const memberId = lookups.sacco_members[0]?.id;
                if (!memberId) throw new Error('No active SACCO member found.');
                await apiClient.post('/sacco/contributions', {
                    sacco_member_id: memberId,
                    reference_number: reference,
                    type: 'deposit',
                    payment_method: 'mpesa',
                    amount: Number(amount),
                    transaction_date: new Date().toISOString().split('T')[0],
                });
            }
            Alert.alert('Posted to Core GL', `${formatKES(amount)} recorded and queued for ledger sync.`);
            setAmount('');
            setReference(`MOB-${Date.now().toString().slice(-6)}`);
        } catch (err: any) {
            Alert.alert('Submission Failed', err?.response?.data?.message || err.message);
        } finally {
            setSubmitting(false);
        }
    };

    const totalPending =
        approvals.loans.length + approvals.requisitions.length + approvals.payroll_runs.length;

    return (
        <SafeAreaView style={styles.container}>
            <ScrollView contentContainerStyle={styles.scroll}>
                {/* Header */}
                <View style={styles.header}>
                    <View>
                        <Text style={styles.greeting}>{user.name}</Text>
                        <Text style={styles.roleTag}>
                            {user.is_group_admin ? 'GROUP ADMIN • ALL ENTITIES' : 'ENTITY-SCOPED STAFF'}
                        </Text>
                    </View>
                    <TouchableOpacity
                        onPress={async () => {
                            await AuthService.logout();
                            onLogout();
                        }}
                        style={styles.logoutBtn}
                    >
                        <Text style={styles.logoutText}>Sign Out</Text>
                    </TouchableOpacity>
                </View>

                {/* Navigation Tabs */}
                <View style={styles.tabBar}>
                    <TouchableOpacity
                        style={[styles.tabBtn, tab === 'entities' && styles.tabBtnActive]}
                        onPress={() => setTab('entities')}
                    >
                        <Text style={[styles.tabText, tab === 'entities' && styles.tabTextActive]}>
                            Entities
                        </Text>
                    </TouchableOpacity>
                    <TouchableOpacity
                        style={[styles.tabBtn, tab === 'approvals' && styles.tabBtnActive]}
                        onPress={() => setTab('approvals')}
                    >
                        <Text style={[styles.tabText, tab === 'approvals' && styles.tabTextActive]}>
                            Approvals {totalPending > 0 ? `(${totalPending})` : ''}
                        </Text>
                    </TouchableOpacity>
                    <TouchableOpacity
                        style={[styles.tabBtn, tab === 'collect' && styles.tabBtnActive]}
                        onPress={() => setTab('collect')}
                    >
                        <Text style={[styles.tabText, tab === 'collect' && styles.tabTextActive]}>
                            Collect
                        </Text>
                    </TouchableOpacity>
                </View>

                {/* TAB 1: ENTITIES */}
                {tab === 'entities' && (
                    <>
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
                    </>
                )}

                {/* TAB 2: EXECUTIVE APPROVALS */}
                {tab === 'approvals' && (
                    <View style={styles.grid}>
                        {loadingApprovals ? (
                            <ActivityIndicator color="#4F46E5" style={{ marginTop: 24 }} />
                        ) : totalPending === 0 ? (
                            <View style={styles.card}>
                                <Text style={styles.emptyText}>No pending approvals right now.</Text>
                            </View>
                        ) : (
                            <>
                                {approvals.loans.map((loan) => (
                                    <View key={`loan-${loan.id}`} style={styles.card}>
                                        <Text style={styles.badgeAmber}>SACCO LOAN APPLICATION</Text>
                                        <Text style={styles.cardTitle}>
                                            {loan.loan_number} • {loan.member?.first_name} {loan.member?.last_name}
                                        </Text>
                                        <Text style={styles.cardAmount}>{formatKES(loan.principal_amount)}</Text>
                                        <TouchableOpacity
                                            style={styles.approveBtn}
                                            onPress={() => handleApprove(`/mobile/approvals/loans/${loan.id}`)}
                                        >
                                            <Text style={styles.approveBtnText}>Approve & Disburse</Text>
                                        </TouchableOpacity>
                                    </View>
                                ))}

                                {approvals.requisitions.map((pr) => (
                                    <View key={`pr-${pr.id}`} style={styles.card}>
                                        <Text style={styles.badgeAmber}>PROCUREMENT LPO ({pr.entity?.code})</Text>
                                        <Text style={styles.cardTitle}>
                                            {pr.requisition_number} • {pr.item_summary}
                                        </Text>
                                        <Text style={styles.cardAmount}>{formatKES(pr.estimated_amount)}</Text>
                                        <TouchableOpacity
                                            style={styles.approveBtn}
                                            onPress={() => handleApprove(`/mobile/approvals/lpos/${pr.id}`)}
                                        >
                                            <Text style={styles.approveBtnText}>Approve LPO</Text>
                                        </TouchableOpacity>
                                    </View>
                                ))}

                                {approvals.payroll_runs.map((run) => (
                                    <View key={`pay-${run.id}`} style={styles.card}>
                                        <Text style={styles.badgeAmber}>MONTHLY GROUP PAYROLL</Text>
                                        <Text style={styles.cardTitle}>{run.run_number}</Text>
                                        <Text style={styles.cardAmount}>Net Pay: {formatKES(run.total_net_pay)}</Text>
                                        <TouchableOpacity
                                            style={styles.approveBtn}
                                            onPress={() => handleApprove(`/mobile/approvals/payroll/${run.id}`)}
                                        >
                                            <Text style={styles.approveBtnText}>Approve & Post to Core GL</Text>
                                        </TouchableOpacity>
                                    </View>
                                ))}
                            </>
                        )}
                    </View>
                )}

                {/* TAB 3: FIELD COLLECTIONS */}
                {tab === 'collect' && (
                    <View style={styles.card}>
                        <Text style={styles.sectionTitle}>Quick Field Receipting</Text>
                        <View style={styles.switchRow}>
                            <TouchableOpacity
                                style={[styles.switchBtn, collectType === 'church' && styles.switchBtnActive]}
                                onPress={() => setCollectType('church')}
                            >
                                <Text style={collectType === 'church' ? styles.switchTextActive : styles.switchText}>
                                    Church Tithe ({lookups.congregations[0]?.code || 'MAIN'})
                                </Text>
                            </TouchableOpacity>
                            <TouchableOpacity
                                style={[styles.switchBtn, collectType === 'sacco' && styles.switchBtnActive]}
                                onPress={() => setCollectType('sacco')}
                            >
                                <Text style={collectType === 'sacco' ? styles.switchTextActive : styles.switchText}>
                                    SACCO Deposit ({lookups.sacco_members[0]?.member_number || 'Member'})
                                </Text>
                            </TouchableOpacity>
                        </View>

                        <TextInput
                            style={styles.input}
                            placeholder="M-Pesa / Receipt Reference"
                            value={reference}
                            onChangeText={setReference}
                        />
                        <TextInput
                            style={styles.input}
                            placeholder="Amount (KES)"
                            keyboardType="numeric"
                            value={amount}
                            onChangeText={setAmount}
                        />

                        <TouchableOpacity
                            style={styles.approveBtn}
                            onPress={handleFieldSubmit}
                            disabled={submitting}
                        >
                            <Text style={styles.approveBtnText}>
                                {submitting ? 'Posting...' : 'Record & Sync to Core GL'}
                            </Text>
                        </TouchableOpacity>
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
        marginBottom: 14,
    },
    greeting: { fontSize: 17, fontWeight: '700', color: '#111827' },
    roleTag: { fontSize: 11, fontWeight: '700', color: '#059669', marginTop: 2 },
    logoutBtn: { backgroundColor: '#FEE2E2', paddingHorizontal: 12, paddingVertical: 8, borderRadius: 8 },
    logoutText: { color: '#B91C1C', fontWeight: '600', fontSize: 12 },
    tabBar: { flexDirection: 'row', backgroundColor: '#E5E7EB', borderRadius: 10, padding: 4, marginBottom: 16 },
    tabBtn: { flex: 1, paddingVertical: 9, borderRadius: 8, alignItems: 'center' },
    tabBtnActive: { backgroundColor: '#4F46E5' },
    tabText: { fontSize: 13, fontWeight: '600', color: '#374151' },
    tabTextActive: { color: '#FFFFFF' },
    sectionTitle: { fontSize: 13, fontWeight: '700', color: '#4B5563', marginBottom: 10, textTransform: 'uppercase' },
    grid: { gap: 10 },
    entityCard: { backgroundColor: '#FFFFFF', padding: 15, borderRadius: 10, borderWidth: 1, borderColor: '#E5E7EB' },
    entityCardActive: { borderColor: '#4F46E5', backgroundColor: '#EEF2FF' },
    entityCode: { fontSize: 11, fontWeight: '800', color: '#4F46E5' },
    entityName: { fontSize: 15, fontWeight: '600', color: '#111827', marginTop: 2 },
    previewBox: { marginTop: 18, backgroundColor: '#111827', borderRadius: 10, padding: 14 },
    previewTitle: { color: '#34D399', fontWeight: '700', fontSize: 13, marginBottom: 8 },
    jsonText: { color: '#E5E7EB', fontFamily: 'monospace', fontSize: 11 },
    card: { backgroundColor: '#FFFFFF', padding: 16, borderRadius: 12, borderWidth: 1, borderColor: '#E5E7EB' },
    badgeAmber: { fontSize: 10, fontWeight: '800', color: '#B45309', marginBottom: 4 },
    cardTitle: { fontSize: 15, fontWeight: '700', color: '#111827' },
    cardAmount: { fontSize: 16, fontWeight: '800', color: '#059669', marginVertical: 8 },
    approveBtn: { backgroundColor: '#059669', paddingVertical: 12, borderRadius: 8, alignItems: 'center', marginTop: 4 },
    approveBtnText: { color: '#FFFFFF', fontWeight: '700', fontSize: 14 },
    emptyText: { textAlign: 'center', color: '#6B7280', fontSize: 14 },
    switchRow: { flexDirection: 'row', gap: 8, marginBottom: 12 },
    switchBtn: { flex: 1, padding: 10, borderRadius: 8, borderWidth: 1, borderColor: '#D1D5DB', alignItems: 'center' },
    switchBtnActive: { backgroundColor: '#EEF2FF', borderColor: '#4F46E5' },
    switchText: { fontSize: 12, color: '#4B5563', fontWeight: '600' },
    switchTextActive: { fontSize: 12, color: '#4F46E5', fontWeight: '700' },
    input: { borderWidth: 1, borderColor: '#D1D5DB', borderRadius: 8, padding: 12, fontSize: 14, marginBottom: 12 },
});

