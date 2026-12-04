import apiClient from './apiClient';

export const financeService = {
    /**
     * Mengambil ringkasan saldo kas, total pemasukan, dan total pengeluaran
     */
    async getSummary() {
        return await apiClient.get('/admin/finances/summary');
    },

    /**
     * Mengambil mutasi buku besar kas (General Ledger)
     */
    async getTransactions(params = {}) {
        return await apiClient.get('/admin/finances/transactions', { params });
    },

    /**
     * Mencatat pengeluaran kas baru (Maker)
     */
    async createExpense(payload) {
        return await apiClient.post('/admin/expenses', payload);
    },

    /**
     * Menyetujui pengeluaran kas (Checker) - Menegakkan prinsip Maker-Checker
     */
    async approveExpense(expenseId) {
        return await apiClient.post(`/admin/expenses/${expenseId}/approve`);
    },

    /**
     * Pratinjau rekonsiliasi kas dan mutasi bank
     */
    async getReconciliationPreview() {
        return await apiClient.get('/admin/finances/reconciliation');
    },

    /**
     * Melakukan komit rekonsiliasi kas
     */
    async commitReconciliation(payload) {
        return await apiClient.post('/admin/finances/reconciliation/commit', payload);
    },

    /**
     * Mengunduh data laporan arus kas (Cash Flow)
     */
    async getCashFlowReport(params = {}) {
        return await apiClient.get('/admin/reports/cash-flow', { params });
    },
};

export default financeService;
