import apiClient from './apiClient';

export const surveyService = {
    /**
     * Menyimpan hasil survei lapangan faktual oleh Petugas Sosial
     */
    async submitSurvey(applicationId, payload) {
        return await apiClient.post(`/admin/applications/${applicationId}/surveys`, payload);
    },

    /**
     * Menyimpan penilaian kelayakan formal (assessment & scoring)
     */
    async submitAssessment(applicationId, payload) {
        return await apiClient.post(`/admin/applications/${applicationId}/assessments`, payload);
    },

    /**
     * Menugaskan petugas sosial untuk melakukan survei calon penerima
     */
    async assignOfficer(beneficiaryId, officerId) {
        return await apiClient.post(`/admin/beneficiaries/${beneficiaryId}/assign`, {
            assigned_to: officerId,
        });
    },
};

export default surveyService;
