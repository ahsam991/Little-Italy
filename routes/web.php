<?php
// Route definitions: [method, pattern, controller, action] — {id} and {slug} placeholders.
return [
 ["GET","install","InstallerController","form"],["POST","install","InstallerController","install"],
 // Public SaaS site
 ["GET","","PublicController","home"],["GET","pricing","PublicController","pricing"],
 ["GET","faq","PublicController","faq"],["GET","terms","PublicController","terms"],["GET","privacy","PublicController","privacy"],
 ["GET","signup","PublicController","signupForm"],["POST","signup","PublicController","signup"],
 ["GET","verify-email","PublicController","verifyEmail"],["POST","verify-email/resend","PublicController","resendVerification"],
 ["GET","onboarding","PublicController","onboarding"],
 // Auth
 ["GET","login","AuthController","loginForm"],["POST","login","AuthController","login"],["POST","logout","AuthController","logout"],
 ["GET","change-password","AuthController","changePasswordForm"],["POST","change-password","AuthController","changePassword"],
 ["GET","forgot-password","AuthController","forgotForm"],["POST","forgot-password","AuthController","forgot"],
 ["GET","reset-password","AuthController","resetForm"],["POST","reset-password","AuthController","reset"],
 // Tenant app
 ["GET","dashboard","DashboardController","index"],
 ["GET","notifications","DashboardController","notifications"],["POST","notifications/read","DashboardController","markNotificationsRead"],
 // Billing (tenant owner)
 ["GET","billing","BillingController","index"],["POST","billing/plan","BillingController","changePlan"],
 ["POST","billing/checkout","BillingController","checkout"],["POST","billing/portal","BillingController","portal"],
 ["POST","billing/cancel","BillingController","cancel"],["POST","billing/reactivate","BillingController","reactivate"],
 ["GET","billing/export","BillingController","export"],["POST","billing/closure-request","BillingController","closureRequest"],
 ["GET","suspended","BillingController","suspended"],
 // Platform super admin (metadata only)
 ["GET","platform","PlatformController","index"],
 ["POST","platform/tenants/{id}/suspend","PlatformController","suspend"],
 ["POST","platform/tenants/{id}/reactivate","PlatformController","reactivate"],
 ["POST","platform/tenants/{id}/extend-trial","PlatformController","extendTrial"],
 ["POST","platform/tenants/{id}/plan","PlatformController","changePlan"],
 ["POST","platform/tenants/{id}/mark-paid","PlatformController","markPaid"],
 ["GET","platform/plans","PlatformController","plans"],["POST","platform/plans/{id}","PlatformController","updatePlan"],
 ["GET","platform/events","PlatformController","events"],
 ["POST","platform/closure/{id}/confirm","PlatformController","confirmClosure"],
 // Stripe webhook + cron (no CSRF; signature / token verified in controller)
 ["POST","stripe/webhook","StripeController","webhook"],
 ["GET","cron/run","StripeController","cron"],
 // Workforce actions
 ["POST","attendance/clock","WorkforceController","clock"],
 ["POST","attendance/{id}/approve","WorkforceController","approveAttendance"],
 ["POST","break-requests/{id}/approve","WorkforceController","approveBreak"],
 ["POST","branches/{id}/break-code","WorkforceController","setBreakCode"],
 ["POST","attendance-adjustments/{id}/approve","WorkforceController","approveAdjustment"],
 ["POST","shift-swaps/{id}/approve","WorkforceController","approveSwap"],
 ["POST","leave-requests/{id}/approve","WorkforceController","approveLeave"],
 ["POST","expenses/{id}/approve","WorkforceController","approveExpense"],
 ["GET","expenses/{id}/receipt","WorkforceController","downloadReceipt"],
 ["POST","applications/{id}/convert","WorkforceController","convertCandidate"],
 ["GET","documents/{id}/download","WorkforceController","downloadDocument"],
 ["POST","documents/{id}/verify","WorkforceController","verifyDocument"],
 ["POST","asset-assignments/{id}/return","WorkforceController","returnAsset"],
 ["POST","users/{id}/access","WorkforceController","assignUserAccess"],
 ["POST","users/{id}/reset-link","AuthController","adminResetLink"],
 ["POST","roles/{id}/permissions","WorkforceController","assignRolePermissions"],
 ["GET","payroll/generate","PayrollController","generateForm"],["POST","payroll/generate","PayrollController","generate"],
 ["POST","payroll-runs/{id}/approve","PayrollController","approveRun"],
 ["GET","payslips/{id}/print","PayrollController","payslipPrint"],
 ["GET","reports","ReportController","index"],
 ["GET","settings-page","ReportController","settingsPage"],["POST","settings-page","ReportController","saveSettings"],
 ["POST","settings/remove-demo","ReportController","removeDemo"],
 // Generic module CRUD (must stay last)
 ["GET","{slug}","CrudController","index"],["GET","{slug}/create","CrudController","create"],["POST","{slug}","CrudController","store"],
 ["GET","{slug}/{id}","CrudController","show"],["GET","{slug}/{id}/edit","CrudController","edit"],["POST","{slug}/{id}","CrudController","update"],["POST","{slug}/{id}/delete","CrudController","destroy"],
];
