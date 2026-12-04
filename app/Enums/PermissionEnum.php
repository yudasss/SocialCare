<?php

namespace App\Enums;

enum PermissionEnum: string
{
    // User & Role Management
    case USERS_VIEW = 'users.view';
    case USERS_CREATE = 'users.create';
    case USERS_UPDATE = 'users.update';
    case USERS_DELETE = 'users.delete';
    case ROLES_MANAGE = 'roles.manage';

    // Organization & Platform Settings
    case ORGANIZATIONS_VIEW = 'organizations.view';
    case ORGANIZATIONS_MANAGE = 'organizations.manage';
    case PLATFORM_SETTINGS_MANAGE = 'platform.settings.manage';

    // Donation Programs
    case PROGRAMS_VIEW = 'programs.view';
    case PROGRAMS_CREATE = 'programs.create';
    case PROGRAMS_UPDATE = 'programs.update';
    case PROGRAMS_PUBLISH = 'programs.publish';
    case PROGRAMS_DELETE = 'programs.delete';

    // Donors & Public Donations
    case DONORS_VIEW = 'donors.view';
    case DONATIONS_VIEW = 'donations.view';
    case DONATIONS_CREATE = 'donations.create';
    case DONATIONS_VERIFY = 'donations.verify';
    case DONATIONS_REJECT = 'donations.reject';
    case DONATIONS_VIEW_OWN = 'donations.view_own';
    case DONATIONS_RECEIPT_DOWNLOAD = 'donations.receipt_download';

    // Beneficiaries & Applications
    case BENEFICIARIES_VIEW = 'beneficiaries.view';
    case BENEFICIARIES_CREATE = 'beneficiaries.create';
    case BENEFICIARIES_UPDATE = 'beneficiaries.update';
    case BENEFICIARIES_VERIFY = 'beneficiaries.verify';
    case BENEFICIARIES_APPROVE = 'beneficiaries.approve';
    case BENEFICIARIES_DELETE = 'beneficiaries.delete';

    case APPLICATIONS_VIEW = 'applications.view';
    case APPLICATIONS_CREATE = 'applications.create';
    case APPLICATIONS_REVIEW = 'applications.review';
    case APPLICATIONS_APPLY = 'applications.apply';
    case APPLICATIONS_VIEW_OWN = 'applications.view_own';
    case DOCUMENTS_UPLOAD = 'documents.upload';

    // Surveys & Eligibility Assessment
    case SURVEYS_CONDUCT = 'surveys.conduct';
    case ASSESSMENTS_EVALUATE = 'assessments.evaluate';

    // Assistance Distribution
    case DISTRIBUTIONS_VIEW = 'distributions.view';
    case DISTRIBUTIONS_CREATE = 'distributions.create';
    case DISTRIBUTIONS_CONFIRM = 'distributions.confirm';
    case DISTRIBUTIONS_PROOF_UPLOAD = 'distributions.proof_upload';

    // Financial & Expenses Management
    case FINANCE_VIEW = 'finance.view';
    case FINANCE_CREATE = 'finance.create';
    case FINANCE_APPROVE = 'finance.approve';

    // Reports & Analytics
    case REPORTS_VIEW = 'reports.view';
    case REPORTS_EXPORT = 'reports.export';

    // Audit Trail
    case AUDIT_VIEW = 'audit.view';

    /**
     * Mengambil seluruh nilai permission.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
