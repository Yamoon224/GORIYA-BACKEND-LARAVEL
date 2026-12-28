<?php

use App\Http\Controllers\Api\AdminAiController;
use App\Http\Controllers\Api\AdminAnalyticsController;
use App\Http\Controllers\Api\AdminAuditLogsController;
use App\Http\Controllers\Api\AdminAuthController;
use App\Http\Controllers\Api\AdminCompaniesController;
use App\Http\Controllers\Api\AdminCourseProjectsController;
use App\Http\Controllers\Api\AdminCoursesController;
use App\Http\Controllers\Api\AdminCourseTaxonomyController;
use App\Http\Controllers\Api\AdminDashboardController;
use App\Http\Controllers\Api\AdminJobsController;
use App\Http\Controllers\Api\AdminInfluencerPayoutsController;
use App\Http\Controllers\Api\AdminInfluencersController;
use App\Http\Controllers\Api\AdminMailCampaignsController;
use App\Http\Controllers\Api\AdminPlanningController;
use App\Http\Controllers\Api\AdminPortfoliosController;
use App\Http\Controllers\Api\AdminPotentialPartnersController;
use App\Http\Controllers\Api\AdminPromoCampaignsController;
use App\Http\Controllers\Api\AdminPromoCodesController;
use App\Http\Controllers\Api\AdminStudentsController;
use App\Http\Controllers\Api\AdminSystemController;
use App\Http\Controllers\Api\AnalyticsController;
use App\Http\Controllers\Api\AnonymousUsageController;
use App\Http\Controllers\Api\ApiClientsController;
use App\Http\Controllers\Api\ArticlesController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CalendarEventsController;
use App\Http\Controllers\Api\CallSessionsController;
use App\Http\Controllers\Api\CandidateAssessmentsController;
use App\Http\Controllers\Api\CandidaturesController;
use App\Http\Controllers\Api\CareerDashboardController;
use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\CommunitiesController;
use App\Http\Controllers\Api\CompaniesController;
use App\Http\Controllers\Api\CompanyResearchController;
use App\Http\Controllers\Api\ConnectionsController;
use App\Http\Controllers\Api\CourseProjectsController;
use App\Http\Controllers\Api\CoursesController;
use App\Http\Controllers\Api\CvAnalysisController;
use App\Http\Controllers\Api\CvController;
use App\Http\Controllers\Api\CvProfileController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DeviceTokensController;
use App\Http\Controllers\Api\EmployeeContractsController;
use App\Http\Controllers\Api\EmployeeLeavesController;
use App\Http\Controllers\Api\EmployeeSurveysController;
use App\Http\Controllers\Api\EmployeesController;
use App\Http\Controllers\Api\FeatureUsageController;
use App\Http\Controllers\Api\EnrollmentsController;
use App\Http\Controllers\Api\External\ExternalCandidateAssessmentsController;
use App\Http\Controllers\Api\External\ExternalCandidaturesController;
use App\Http\Controllers\Api\External\ExternalJobOffersController;
use App\Http\Controllers\Api\HrRequestsController;
use App\Http\Controllers\Api\InterviewSessionsController;
use App\Http\Controllers\Api\JobOffersController;
use App\Http\Controllers\Api\EmployeeDocumentsController;
use App\Http\Controllers\Api\RecruitmentController;
use App\Http\Controllers\Api\RecruitmentInterviewsController;
use App\Http\Controllers\Api\LearningController;
use App\Http\Controllers\Api\LunionMeetWebhookController;
use App\Http\Controllers\Api\MatchingResultsController;
use App\Http\Controllers\Api\MessagesController;
use App\Http\Controllers\Api\MyEmployeeController;
use App\Http\Controllers\Api\MyInterviewsController;
use App\Http\Controllers\Api\MyProfileController;
use App\Http\Controllers\Api\MyResumesController;
use App\Http\Controllers\Api\NewsletterController;
use App\Http\Controllers\Api\NotificationsController;
use App\Http\Controllers\Api\PaiementProWebhookController;
use App\Http\Controllers\Api\PartnerUnsubscribeController;
use App\Http\Controllers\Api\PayrollRunsController;
use App\Http\Controllers\Api\PayrollSettingsController;
use App\Http\Controllers\Api\PayslipsController;
use App\Http\Controllers\Api\PitchController;
use App\Http\Controllers\Api\PortfoliosController;
use App\Http\Controllers\Api\PostsController;
use App\Http\Controllers\Api\PresentationsController;
use App\Http\Controllers\Api\PromoCodesController;
use App\Http\Controllers\Api\PublicProfileController;
use App\Http\Controllers\Api\ScoringResultsController;
use App\Http\Controllers\Api\StudioController;
use App\Http\Controllers\Api\SubscriptionsController;
use App\Http\Controllers\Api\UserLocaleController;
use App\Http\Controllers\Api\UsersController;
use App\Models\StudioDocument;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Parité stricte avec le backend NestJS : mêmes chemins, sans préfixe /api
| (voir bootstrap/app.php, apiPrefix: ''). Posture "protégé par défaut",
| comme le JwtAuthGuard global de NestJS — voir Section "Auth / security
| design" du plan de migration pour l'énumération exacte des routes
| publiques/privées/admin.
|
| Rempli au fil des phases (Phase 1 : auth + users + companies, etc.).
|
| Routes déclarées middleware par middleware (pas de groupes contigus) : les
| routes statiques ("paginate") doivent être enregistrées AVANT les routes à
| segment générique ("{id}") pour le même verbe HTTP, sous peine d'être
| avalées par le wildcard — Laravel matche dans l'ordre d'enregistrement.
|
*/

// --- Auth ---
Route::post('/auth/login', [AuthController::class, 'login']);
Route::post('/auth/logout', [AuthController::class, 'logout']);
Route::post('/auth/otp/request', [AuthController::class, 'requestOtp']);
Route::post('/auth/otp/verify', [AuthController::class, 'verifyOtp']);
Route::post('/auth/password/forgot', [AuthController::class, 'forgotPassword']);
Route::post('/auth/password/reset', [AuthController::class, 'resetPassword']);
Route::post('/auth/google', [AuthController::class, 'google']);
Route::post('/auth/linkedin', [AuthController::class, 'linkedin']);
Route::get('/auth/profile', [AuthController::class, 'profile'])->middleware('auth:api');
// Pas de middleware auth:api : le contrôleur accepte un token expiré tant
// qu'il reste dans la fenêtre refresh_ttl (voir AuthService::refresh).
Route::post('/auth/refresh', [AuthController::class, 'refresh']);

// --- Cron externe (secret CRON_SECRET) ---
Route::match(['get', 'post'], '/cron/subscriptions/expire', [\App\Http\Controllers\Api\CronController::class, 'expireSubscriptions']);
Route::match(['get', 'post'], '/cron/queue/work', [\App\Http\Controllers\Api\CronController::class, 'processQueue']);

// --- Users ---
Route::post('/users', [UsersController::class, 'store']);
Route::get('/users', [UsersController::class, 'index'])->middleware(['auth:api', 'role:ADMIN']);
Route::get('/users/paginate', [UsersController::class, 'paginate'])->middleware(['auth:api', 'role:ADMIN']);
Route::get('/users/stats', [UsersController::class, 'stats'])->middleware(['auth:api', 'role:ADMIN']);
// NOTE: pas de restriction "propriétaire uniquement" sur show/update — limitation
// héritée du backend NestJS (RolesGuard laisse passer tout utilisateur authentifié
// ici), volontairement préservée pour la parité.
Route::get('/users/{id}', [UsersController::class, 'show'])->middleware('auth:api');
Route::patch('/users/{id}', [UsersController::class, 'update'])->middleware('auth:api');
Route::delete('/users/{id}', [UsersController::class, 'destroy'])->middleware(['auth:api', 'role:ADMIN']);

// --- Companies ---
Route::get('/companies', [CompaniesController::class, 'index']);
Route::get('/companies/paginate', [CompaniesController::class, 'paginate']);
Route::get('/companies/sectors', [CompaniesController::class, 'sectors']);
Route::get('/companies/{id}', [CompaniesController::class, 'show']);
// Inscription publique (crée la company + son utilisateur ENTERPRISE) — pas
// d'auth:api ici, symétrique avec POST /users (CreateCompanyRequest::authorize()
// retourne déjà true sans conditions ; le middleware était incohérent avec le
// flux de signup public réellement utilisé par le frontend entreprise).
Route::post('/companies', [CompaniesController::class, 'store']);
Route::patch('/companies/{id}', [CompaniesController::class, 'update'])->middleware('auth:api');
Route::delete('/companies/{id}', [CompaniesController::class, 'destroy'])->middleware('auth:api');

// --- Job Offers ---
Route::get('/job-offers', [JobOffersController::class, 'index']);
Route::get('/job-offers/paginate', [JobOffersController::class, 'paginate']);
Route::get('/job-offers/categories', [JobOffersController::class, 'categories']);
Route::get('/job-offers/{id}', [JobOffersController::class, 'show']);
Route::post('/job-offers', [JobOffersController::class, 'store'])->middleware('auth:api');
Route::patch('/job-offers/{id}', [JobOffersController::class, 'update'])->middleware('auth:api');
Route::delete('/job-offers/{id}', [JobOffersController::class, 'destroy'])->middleware('auth:api');

// Candidature/bookmark : réutilise AdminJobsController/AdminCompaniesController
// (déjà scopés sur $request->user()->id, pas de logique propre à ADMIN) sans
// exiger role:ADMIN — ce sont des actions candidat/utilisateur normales.
Route::middleware('auth:api')->group(function () {
    Route::get('/me/followed-companies', [AdminCompaniesController::class, 'followedCompanies']);
    Route::get('/me/saved-jobs', [AdminJobsController::class, 'savedJobsList']);
    Route::get('/me/applied-jobs', [AdminJobsController::class, 'appliedJobsList']);

    // Bibliothèque de CV du candidat (étape « CV » du wizard de candidature).
    // POST pour l'upload : PHP ne parse pas les corps multipart en PATCH/PUT.
    // Quota des fonctionnalités "Limité" du forfait actif (création de CV,
    // génération de documents, analyse de CV) — voir FeatureUsageController.
    Route::get('/me/feature-usage/{featureKey}', [FeatureUsageController::class, 'status']);
    Route::post('/me/feature-usage/{featureKey}/consume', [FeatureUsageController::class, 'consume']);

    // Garde d'accès « Adapter son CV à une offre » (Premium) : appelée par la
    // route Next /api/adapter-cv avant tout appel IA. 403 si le forfait actif
    // n'inclut pas `adaptation_cv`.
    Route::get('/me/plan-features/adaptation_cv', fn () => response()->json(['allowed' => true]))
        ->middleware('plan.feature:adaptation_cv');

    Route::get('/me/resumes', [MyResumesController::class, 'index']);
    Route::post('/me/resumes', [MyResumesController::class, 'store']);
    Route::patch('/me/resumes/{id}', [MyResumesController::class, 'update']);
    Route::delete('/me/resumes/{id}', [MyResumesController::class, 'destroy']);
    Route::post('/job-offers/{jobId}/apply', [AdminJobsController::class, 'applyToJob']);
    Route::post('/job-offers/{jobId}/save', [AdminJobsController::class, 'saveJob']);
    Route::delete('/job-offers/{jobId}/save', [AdminJobsController::class, 'unsaveJob']);
    Route::get('/job-offers/{id}/match', [JobOffersController::class, 'match']);
    Route::post('/companies/{companyId}/follow', [AdminCompaniesController::class, 'follow']);
    Route::delete('/companies/{companyId}/follow', [AdminCompaniesController::class, 'unfollow']);
});

// --- Public Profiles (Profil Public GORIYA) ---
Route::get('/profile/me', [PublicProfileController::class, 'me'])->middleware('auth:api');
Route::patch('/profile/me', [PublicProfileController::class, 'update'])->middleware('auth:api');
// Sans middleware auth : le jeton est facultatif et ne sert qu'à déterminer le
// mode de lecture (propriétaire / membre / visiteur).
Route::get('/profiles/{ref}', [PublicProfileController::class, 'show']);

// --- Profil de l'utilisateur authentifié (titre, localisation, bio) ---
Route::middleware('auth:api')->group(function () {
    Route::get('/me/profile', [MyProfileController::class, 'show']);
    Route::patch('/me/profile', [MyProfileController::class, 'update']);
});

// --- CV (brouillon du créateur de CV, un par utilisateur) ---
Route::middleware('auth:api')->group(function () {
    Route::get('/me/cv', [CvController::class, 'show']);
    Route::put('/me/cv', [CvController::class, 'update']);
    Route::delete('/me/cv', [CvController::class, 'destroy']);
});

// --- Profil extrait du CV, validé sur /resultat-analyse-cv (un par utilisateur) ---
Route::middleware('auth:api')->group(function () {
    Route::get('/me/cv-profile', [CvProfileController::class, 'show']);
    Route::put('/me/cv-profile', [CvProfileController::class, 'update']);
});

// --- Entretiens du candidat authentifié (lecture seule, tous recruteurs confondus) ---
Route::middleware('auth:api')->group(function () {
    Route::get('/me/interviews', [MyInterviewsController::class, 'index']);
});

// --- Espace employé : fiche employé (tous employeurs confondus) + congés et
// demandes RH en libre-service, pour tout USER ayant été embauché sur Goriya
// (résolu depuis Employee.user_id, jamais depuis un identifiant du path). ---
Route::middleware('auth:api')->group(function () {
    Route::get('/me/employee', [MyEmployeeController::class, 'show']);
    Route::get('/me/employee/leaves', [MyEmployeeController::class, 'leaves']);
    Route::post('/me/employee/leaves', [MyEmployeeController::class, 'storeLeave']);
    Route::delete('/me/employee/leaves/{id}', [MyEmployeeController::class, 'destroyLeave']);
    Route::get('/me/employee/hr-requests', [MyEmployeeController::class, 'hrRequests']);
    Route::post('/me/employee/hr-requests', [MyEmployeeController::class, 'storeHrRequest']);
    Route::delete('/me/employee/hr-requests/{id}', [MyEmployeeController::class, 'destroyHrRequest']);
    Route::get('/me/employee/evaluations', [MyEmployeeController::class, 'evaluations']);
});

// --- Portfolios ---
Route::get('/portfolios', [PortfoliosController::class, 'index']);
Route::get('/portfolios/paginate', [PortfoliosController::class, 'paginate']);
Route::get('/portfolios/{id}', [PortfoliosController::class, 'show']);
Route::post('/portfolios', [PortfoliosController::class, 'store'])->middleware('auth:api');
// POST pour l'upload : PHP ne parse pas les corps multipart en PATCH/PUT.
Route::post('/portfolios/photo', [PortfoliosController::class, 'uploadPhoto'])->middleware('auth:api');
Route::patch('/portfolios/{id}', [PortfoliosController::class, 'update'])->middleware('auth:api');
Route::delete('/portfolios/{id}', [PortfoliosController::class, 'destroy'])->middleware('auth:api');

// --- GORIYA Connect : Connections, Communities, Posts ---
Route::middleware('auth:api')->group(function () {
    Route::post('/users/{userId}/follow', [ConnectionsController::class, 'follow']);
    Route::delete('/users/{userId}/follow', [ConnectionsController::class, 'unfollow']);
    Route::get('/me/locale', [UserLocaleController::class, 'show']);
    Route::patch('/me/locale', [UserLocaleController::class, 'update']);
    Route::get('/me/followers', [ConnectionsController::class, 'followers']);
    Route::get('/me/following', [ConnectionsController::class, 'following']);
    Route::get('/me/recommendations/people', [ConnectionsController::class, 'peopleRecommendations']);
    Route::get('/me/recommendations/job-offers', [ConnectionsController::class, 'jobOfferRecommendations']);
    Route::get('/me/recommendations/communities', [CommunitiesController::class, 'recommendations']);

    Route::post('/communities', [CommunitiesController::class, 'store']);
    Route::post('/communities/{id}/join', [CommunitiesController::class, 'join']);
    Route::delete('/communities/{id}/join', [CommunitiesController::class, 'leave']);

    Route::get('/posts/feed', [PostsController::class, 'feed']);
    // POST multipart : un post peut embarquer des images ou un PDF.
    Route::post('/posts', [PostsController::class, 'store']);
    Route::get('/posts/{id}', [PostsController::class, 'show']);
    Route::post('/posts/{id}/like', [PostsController::class, 'toggleLike']);
    Route::post('/posts/{id}/repost', [PostsController::class, 'repost']);
    Route::get('/posts/{id}/comments', [PostsController::class, 'comments']);
    Route::post('/posts/{id}/comments', [PostsController::class, 'storeComment']);
    Route::delete('/posts/{id}/comments/{commentId}', [PostsController::class, 'destroyComment']);
    Route::delete('/posts/{id}', [PostsController::class, 'destroy']);
});

// --- Communities (lecture publique — vitrine, comme Portfolios) ---
Route::get('/communities', [CommunitiesController::class, 'index']);
Route::get('/communities/{id}', [CommunitiesController::class, 'show']);

// --- API B2B : gestion des identifiants/webhooks (JWT entreprise) ---
Route::middleware('auth:api')->group(function () {
    Route::get('/api-clients', [ApiClientsController::class, 'index']);
    Route::post('/api-clients', [ApiClientsController::class, 'store']);
    Route::delete('/api-clients/{id}', [ApiClientsController::class, 'destroy']);
    Route::get('/api-clients/{id}/webhooks', [ApiClientsController::class, 'webhooks']);
    Route::post('/api-clients/{id}/webhooks', [ApiClientsController::class, 'storeWebhook']);
    Route::delete('/api-clients/{id}/webhooks/{webhookId}', [ApiClientsController::class, 'destroyWebhook']);
});

// --- API B2B : namespace externe (authentification par clé, PAS de JWT —
// voir EnsureValidApiKey. Rate limiting dynamique par client, voir
// AppServiceProvider::boot()/RateLimiter::for('api-client')) ---
Route::prefix('external/v1')->middleware(['auth.apikey', 'throttle:api-client'])->group(function () {
    Route::get('/candidatures', [ExternalCandidaturesController::class, 'index']);
    Route::get('/candidatures/{id}', [ExternalCandidaturesController::class, 'show']);
    Route::patch('/candidatures/{id}/status', [ExternalCandidaturesController::class, 'updateStatus']);
    Route::get('/candidatures/{candidatureId}/assessment', [ExternalCandidateAssessmentsController::class, 'show']);
    Route::get('/job-offers', [ExternalJobOffersController::class, 'index']);
});

// --- GORIYA Call : visioconférence (lunion.meet) — pas de route publique,
// rejoindre une session ne demande que de connaître son id (pas de liste
// d'invités/ACL dédiée pour ce MVP, voir CallSessionService) ---
Route::middleware('auth:api')->group(function () {
    Route::get('/calls', [CallSessionsController::class, 'index']);
    Route::post('/calls', [CallSessionsController::class, 'store']);
    Route::get('/calls/lookup', [CallSessionsController::class, 'lookup'])->middleware('throttle:10,1');
    Route::get('/calls/{id}', [CallSessionsController::class, 'show']);
    Route::get('/calls/{id}/room', [CallSessionsController::class, 'room']);
    Route::patch('/calls/{id}/room', [CallSessionsController::class, 'updateRoom']);
    Route::post('/calls/{id}/admissions/{userId}', [CallSessionsController::class, 'decide']);
    Route::post('/calls/{id}/remove', [CallSessionsController::class, 'remove']);
    Route::post('/calls/{id}/join', [CallSessionsController::class, 'join']);
    Route::post('/calls/{id}/end', [CallSessionsController::class, 'end']);
});

// --- GORIYA Call : réception des webhooks lunion.meet (authentifié par
// signature HMAC, pas par JWT — voir LunionMeetWebhookController) ---
Route::post('/webhooks/lunion-meet', [LunionMeetWebhookController::class, 'handle']);

// --- Courses (module Formation — catalogue public, gestion admin) ---
// Le catalogue est public ; /courses/{id} lit le JWT s'il est présent pour
// renvoyer l'état de l'apprenant et déverrouiller les vidéos (voir
// CourseAccessService).
Route::get('/course-categories', [CoursesController::class, 'categories']);
Route::get('/courses', [CoursesController::class, 'index']);
Route::get('/courses/paginate', [CoursesController::class, 'paginate']);
Route::get('/courses/{id}', [CoursesController::class, 'show']);
Route::post('/courses', [CoursesController::class, 'store'])->middleware(['auth:api', 'role:ADMIN']);
Route::delete('/courses/{id}', [CoursesController::class, 'destroy'])->middleware(['auth:api', 'role:ADMIN']);

// --- Enrollments + espace apprenant (progression, favoris, projets, pass) ---
Route::middleware('auth:api')->group(function () {
    Route::get('/enrollments', [EnrollmentsController::class, 'index']);
    Route::post('/courses/{courseId}/enroll', [EnrollmentsController::class, 'enroll']);
    Route::patch('/enrollments/{id}/progress', [EnrollmentsController::class, 'updateProgress']);
    Route::get('/enrollments/{id}/certificate', [EnrollmentsController::class, 'downloadCertificate']);

    Route::get('/me/courses', [LearningController::class, 'myCourses']);
    Route::post('/lessons/{id}/progress', [LearningController::class, 'lessonProgress']);
    Route::get('/me/course-bookmarks', [LearningController::class, 'bookmarks']);
    Route::post('/courses/{courseId}/bookmark', [LearningController::class, 'addBookmark']);
    Route::delete('/courses/{courseId}/bookmark', [LearningController::class, 'removeBookmark']);
    Route::get('/me/course-access', [LearningController::class, 'access']);
    Route::post('/me/course-pass', [LearningController::class, 'activatePass']);

    Route::get('/me/course-projects', [CourseProjectsController::class, 'index']);
    Route::post('/me/course-projects', [CourseProjectsController::class, 'store']);
    Route::patch('/me/course-projects/{id}', [CourseProjectsController::class, 'update']);
    Route::delete('/me/course-projects/{id}', [CourseProjectsController::class, 'destroy']);
    Route::get('/me/course-projects/{id}/file', [CourseProjectsController::class, 'download']);
});

// --- Admin Formation (catalogue, leçons, référentiels, relecture projets) ---
Route::middleware(['auth:api', 'role:ADMIN'])->group(function () {
    Route::get('/admin/courses/paginate', [AdminCoursesController::class, 'paginate']);
    Route::get('/admin/courses/stats', [AdminCoursesController::class, 'stats']);
    Route::post('/admin/courses/upload-image', [AdminCoursesController::class, 'uploadImage']);
    Route::post('/admin/courses', [AdminCoursesController::class, 'store']);
    Route::get('/admin/courses/{id}', [AdminCoursesController::class, 'show']);
    Route::patch('/admin/courses/{id}', [AdminCoursesController::class, 'update']);
    Route::delete('/admin/courses/{id}', [AdminCoursesController::class, 'destroy']);

    Route::get('/admin/courses/{id}/lessons', [AdminCoursesController::class, 'lessons']);
    Route::post('/admin/courses/{id}/lessons', [AdminCoursesController::class, 'storeLesson']);
    Route::post('/admin/courses/{id}/lessons/reorder', [AdminCoursesController::class, 'reorderLessons']);
    Route::patch('/admin/course-lessons/{lessonId}', [AdminCoursesController::class, 'updateLesson']);
    Route::delete('/admin/course-lessons/{lessonId}', [AdminCoursesController::class, 'destroyLesson']);

    Route::get('/admin/course-categories', [AdminCourseTaxonomyController::class, 'categories']);
    Route::post('/admin/course-categories', [AdminCourseTaxonomyController::class, 'storeCategory']);
    Route::patch('/admin/course-categories/{id}', [AdminCourseTaxonomyController::class, 'updateCategory']);
    Route::delete('/admin/course-categories/{id}', [AdminCourseTaxonomyController::class, 'destroyCategory']);
    Route::get('/admin/instructors', [AdminCourseTaxonomyController::class, 'instructors']);
    Route::post('/admin/instructors', [AdminCourseTaxonomyController::class, 'storeInstructor']);
    Route::patch('/admin/instructors/{id}', [AdminCourseTaxonomyController::class, 'updateInstructor']);
    Route::delete('/admin/instructors/{id}', [AdminCourseTaxonomyController::class, 'destroyInstructor']);

    Route::get('/admin/course-projects/paginate', [AdminCourseProjectsController::class, 'paginate']);
    Route::patch('/admin/course-projects/{id}/review', [AdminCourseProjectsController::class, 'review']);
    Route::get('/admin/course-projects/{id}/file', [AdminCourseProjectsController::class, 'download']);
});

// --- Employee Surveys (évaluation anonyme des employés — réservé aux
// comptes rattachés à une entreprise, vérifié dans le contrôleur) ---
Route::middleware('auth:api')->group(function () {
    Route::get('/employee-surveys', [EmployeeSurveysController::class, 'index']);
    // Enquêtes internes : réservées à Business+ (voir SubscriptionPlanSeeder).
    Route::post('/employee-surveys', [EmployeeSurveysController::class, 'store'])
        ->middleware('plan.feature:enquetes_internes');
    Route::get('/employee-surveys/{id}', [EmployeeSurveysController::class, 'show']);
    Route::patch('/employee-surveys/{id}', [EmployeeSurveysController::class, 'update']);
    Route::patch('/employee-surveys/{id}/status', [EmployeeSurveysController::class, 'updateStatus']);
    Route::get('/employee-surveys/{id}/stats', [EmployeeSurveysController::class, 'stats']);
    Route::post('/employee-surveys/{id}/responses', [EmployeeSurveysController::class, 'submitResponse']);
    Route::delete('/employee-surveys/{id}', [EmployeeSurveysController::class, 'destroy']);
});

// --- Services RH : employés, congés et demandes RH (réservé au compte
// entreprise, vérifié dans les contrôleurs — voir ResolvesEnterpriseCompany).
// /employees/hireable-candidatures est déclaré avant le wildcard {id}. ---
Route::middleware('auth:api')->group(function () {
    Route::get('/employees', [EmployeesController::class, 'index']);
    Route::get('/employees/hireable-candidatures', [EmployeesController::class, 'hireableCandidatures']);
    Route::post('/employees/extract-cv', [EmployeesController::class, 'extractCv']);
    Route::post('/employees', [EmployeesController::class, 'store']);
    Route::get('/employees/{id}', [EmployeesController::class, 'show']);
    Route::patch('/employees/{id}', [EmployeesController::class, 'update']);
    Route::delete('/employees/{id}', [EmployeesController::class, 'destroy']);

    // Gestion de paie : réservée à Business+ (voir SubscriptionPlanSeeder).
    // Seules les actions qui "utilisent" la fonctionnalité sont gatées —
    // pas la lecture (payslips déjà émis, historique des runs), disponible
    // même après un éventuel retour à Business, comme pour les CV/documents
    // déjà créés (voir UserFeatureUsageService).
    Route::get('/payroll/settings', [PayrollSettingsController::class, 'show']);
    Route::put('/payroll/settings', [PayrollSettingsController::class, 'update'])
        ->middleware('plan.feature:gestion_paie');
    Route::post('/payroll/settings/reset', [PayrollSettingsController::class, 'reset'])
        ->middleware('plan.feature:gestion_paie');
    Route::get('/payroll/runs', [PayrollRunsController::class, 'index']);
    Route::post('/payroll/runs', [PayrollRunsController::class, 'store'])
        ->middleware('plan.feature:gestion_paie');
    Route::get('/payroll/runs/{id}', [PayrollRunsController::class, 'show']);
    Route::delete('/payroll/runs/{id}', [PayrollRunsController::class, 'destroy']);
    Route::post('/payroll/runs/{id}/recompute', [PayrollRunsController::class, 'recompute']);
    Route::post('/payroll/runs/{id}/validate', [PayrollRunsController::class, 'validateRun']);
    Route::post('/payroll/runs/{id}/reopen', [PayrollRunsController::class, 'reopen']);
    Route::post('/payroll/runs/{id}/pay', [PayrollRunsController::class, 'pay']);
    Route::get('/payroll/runs/{id}/export', [PayrollRunsController::class, 'export']);
    Route::get('/payslips/{id}', [PayslipsController::class, 'show']);
    Route::patch('/payslips/{id}', [PayslipsController::class, 'update']);
    Route::get('/payslips/{id}/document', [PayslipsController::class, 'document']);
    Route::get('/employees/{employeeId}/payslips', [PayslipsController::class, 'employeeIndex']);

    Route::get('/employee-contracts', [EmployeeContractsController::class, 'companyIndex']);
    Route::get('/employees/{employeeId}/contracts', [EmployeeContractsController::class, 'index']);
    Route::post('/employees/{employeeId}/contracts', [EmployeeContractsController::class, 'store']);
    Route::patch('/employee-contracts/{id}', [EmployeeContractsController::class, 'update']);
    Route::patch('/employee-contracts/{id}/status', [EmployeeContractsController::class, 'updateStatus']);
    Route::delete('/employee-contracts/{id}', [EmployeeContractsController::class, 'destroy']);
    Route::post('/employee-contracts/{id}/document', [EmployeeContractsController::class, 'uploadDocument']);
    Route::get('/employee-contracts/{id}/document', [EmployeeContractsController::class, 'downloadDocument']);
    Route::delete('/employee-contracts/{id}/document', [EmployeeContractsController::class, 'deleteDocument']);
    Route::get('/employee-contracts/{id}/draft', [EmployeeContractsController::class, 'draft']);

    Route::get('/employee-leaves', [EmployeeLeavesController::class, 'companyIndex']);
    Route::get('/employee-leaves/balances', [EmployeeLeavesController::class, 'balances']);
    Route::get('/employees/{employeeId}/leaves', [EmployeeLeavesController::class, 'index']);
    Route::post('/employees/{employeeId}/leaves', [EmployeeLeavesController::class, 'store']);
    Route::patch('/employee-leaves/{id}/status', [EmployeeLeavesController::class, 'updateStatus']);
    Route::post('/employee-leaves/bulk-delete', [EmployeeLeavesController::class, 'bulkDestroy']);
    Route::delete('/employee-leaves/{id}', [EmployeeLeavesController::class, 'destroy']);

    Route::get('/hr-requests', [HrRequestsController::class, 'companyIndex']);
    Route::get('/employees/{employeeId}/hr-requests', [HrRequestsController::class, 'index']);
    Route::post('/employees/{employeeId}/hr-requests', [HrRequestsController::class, 'store']);
    Route::patch('/hr-requests/{id}/status', [HrRequestsController::class, 'updateStatus']);
    Route::delete('/hr-requests/{id}', [HrRequestsController::class, 'destroy']);

    Route::get('/recruitment/job-offers', [RecruitmentController::class, 'jobOffers']);
    Route::get('/recruitment/candidates', [RecruitmentController::class, 'candidates']);
    Route::get('/recruitment/candidates/{id}', [RecruitmentController::class, 'show']);
    Route::patch('/recruitment/candidates/{id}/stage', [RecruitmentController::class, 'moveStage']);
    Route::post('/recruitment/candidates/{id}/notes', [RecruitmentController::class, 'storeNote']);
    Route::delete('/recruitment/notes/{id}', [RecruitmentController::class, 'destroyNote']);
    Route::get('/recruitment/interviews', [RecruitmentInterviewsController::class, 'index']);
    Route::post('/recruitment/candidates/{id}/interviews', [RecruitmentInterviewsController::class, 'store']);
    Route::patch('/recruitment/interviews/{id}', [RecruitmentInterviewsController::class, 'update']);
    Route::patch('/recruitment/interviews/{id}/outcome', [RecruitmentInterviewsController::class, 'outcome']);
    Route::delete('/recruitment/interviews/{id}', [RecruitmentInterviewsController::class, 'destroy']);

    Route::get('/hr-documents', [EmployeeDocumentsController::class, 'index']);
    Route::post('/hr-documents', [EmployeeDocumentsController::class, 'store']);
    Route::patch('/hr-documents/{id}', [EmployeeDocumentsController::class, 'update']);
    Route::delete('/hr-documents/{id}', [EmployeeDocumentsController::class, 'destroy']);
    Route::get('/hr-documents/{id}/download', [EmployeeDocumentsController::class, 'download']);
    Route::post('/employees/{employeeId}/documents/generate', [EmployeeDocumentsController::class, 'generate']);
});

// --- Articles (blog Goriya) ---
Route::get('/admin/articles/paginate', [ArticlesController::class, 'adminPaginate'])->middleware(['auth:api', 'role:ADMIN']);
Route::get('/articles', [ArticlesController::class, 'index']);
Route::get('/articles/{slug}', [ArticlesController::class, 'show']);
Route::post('/articles', [ArticlesController::class, 'store'])->middleware(['auth:api', 'role:ADMIN']);
Route::patch('/articles/{id}', [ArticlesController::class, 'update'])->middleware(['auth:api', 'role:ADMIN']);
Route::delete('/articles/{id}', [ArticlesController::class, 'destroy'])->middleware(['auth:api', 'role:ADMIN']);

// --- Candidatures (aucune route publique, contrairement aux deux précédents) ---
Route::middleware('auth:api')->group(function () {
    Route::get('/candidatures', [CandidaturesController::class, 'index']);
    Route::get('/candidatures/paginate', [CandidaturesController::class, 'paginate']);
    Route::get('/candidatures/{id}', [CandidaturesController::class, 'show']);
    Route::post('/candidatures', [CandidaturesController::class, 'store']);
    Route::post('/candidatures/{id}/compatibility', [CandidaturesController::class, 'compatibility']);
    Route::patch('/candidatures/{id}', [CandidaturesController::class, 'update']);
    Route::delete('/candidatures/{id}', [CandidaturesController::class, 'destroy']);
});

// --- Candidate Assessments (Évaluation IA des Candidats — réservé à
// l'entreprise propriétaire de l'offre, vérifié dans le contrôleur) ---
Route::middleware('auth:api')->group(function () {
    Route::post('/candidatures/{candidatureId}/assessment', [CandidateAssessmentsController::class, 'store']);
    Route::get('/candidatures/{candidatureId}/assessment', [CandidateAssessmentsController::class, 'show']);
    Route::get('/candidatures/{candidatureId}/assessment/report', [CandidateAssessmentsController::class, 'downloadReport']);
    Route::get('/job-offers/{jobOfferId}/candidate-assessments/compare', [CandidateAssessmentsController::class, 'compare']);
});

// --- Calendar Events / Interview Sessions / Matching Results / Scoring Results
//
// Tables du back-office, sans propriétaire par ligne : elles portent le nom,
// l'email et les scores de tous les candidats. Hérité de NestJS, tout compte
// connecté pouvait les lire en entier, les modifier et les supprimer — elles
// sont donc réservées à l'administrateur (le back-office passe de toute façon
// par /admin/...). Seule exception : la simulation d'entretien du candidat,
// qui crée sa session puis ne touche qu'à la sienne (contrôle dans
// InterviewSessionsController).
Route::middleware('auth:api')->group(function () {
    // Simulation d'entretien : réservée à Premium (voir SubscriptionPlanSeeder).
    Route::post('/interview-sessions', [InterviewSessionsController::class, 'store'])
        ->middleware('plan.feature:simulation_entretien');
    Route::get('/interview-sessions', [InterviewSessionsController::class, 'index'])->middleware('role:ADMIN');
    Route::get('/interview-sessions/paginate', [InterviewSessionsController::class, 'paginate'])->middleware('role:ADMIN');
    Route::get('/interview-sessions/{id}', [InterviewSessionsController::class, 'show']);
    Route::patch('/interview-sessions/{id}', [InterviewSessionsController::class, 'update']);
    Route::delete('/interview-sessions/{id}', [InterviewSessionsController::class, 'destroy']);
});

Route::middleware(['auth:api', 'role:ADMIN'])->group(function () {
    Route::get('/calendar-events', [CalendarEventsController::class, 'index']);
    Route::get('/calendar-events/paginate', [CalendarEventsController::class, 'paginate']);
    Route::get('/calendar-events/{id}', [CalendarEventsController::class, 'show']);
    Route::post('/calendar-events', [CalendarEventsController::class, 'store']);
    Route::patch('/calendar-events/{id}', [CalendarEventsController::class, 'update']);
    Route::delete('/calendar-events/{id}', [CalendarEventsController::class, 'destroy']);

    Route::get('/matching-results', [MatchingResultsController::class, 'index']);
    Route::get('/matching-results/paginate', [MatchingResultsController::class, 'paginate']);
    Route::get('/matching-results/{id}', [MatchingResultsController::class, 'show']);
    Route::post('/matching-results', [MatchingResultsController::class, 'store']);
    Route::patch('/matching-results/{id}', [MatchingResultsController::class, 'update']);
    Route::delete('/matching-results/{id}', [MatchingResultsController::class, 'destroy']);

    // NOTE: préfixe NestJS réel est 'scoring-results', pas 'scoring'.
    Route::get('/scoring-results', [ScoringResultsController::class, 'index']);
    Route::get('/scoring-results/paginate', [ScoringResultsController::class, 'paginate']);
    Route::get('/scoring-results/{id}', [ScoringResultsController::class, 'show']);
    Route::post('/scoring-results', [ScoringResultsController::class, 'store']);
    Route::patch('/scoring-results/{id}', [ScoringResultsController::class, 'update']);
    Route::delete('/scoring-results/{id}', [ScoringResultsController::class, 'destroy']);
});

// --- Research (Goriya IA Research — aucune route publique, historique scopé
// à l'utilisateur authentifié comme CvAnalysis/InterviewSessions) ---
Route::middleware('auth:api')->group(function () {
    Route::get('/research', [CompanyResearchController::class, 'index']);
    // Recherche avancée sur une entreprise : Standard et Premium seulement.
    Route::post('/research', [CompanyResearchController::class, 'store'])
        ->middleware('plan.feature:recherche_entreprise');
    Route::get('/research/{id}', [CompanyResearchController::class, 'show']);
    Route::patch('/research/{id}/favorite', [CompanyResearchController::class, 'toggleFavorite']);
    Route::delete('/research/{id}', [CompanyResearchController::class, 'destroy']);
});

// --- Pitches (Pitch Goriya — aucune route publique, scopé à l'utilisateur
// authentifié comme Research/CvAnalysis) ---
Route::middleware('auth:api')->group(function () {
    Route::get('/pitches', [PitchController::class, 'index']);
    // Goriya Pitch : réservé à Premium.
    Route::post('/pitches', [PitchController::class, 'store'])
        ->middleware('plan.feature:goriya_pitch');
    Route::get('/pitches/{id}', [PitchController::class, 'show']);
    Route::post('/pitches/{id}/video', [PitchController::class, 'storeVideo']);
    Route::post('/pitches/{id}/avatar-video', [PitchController::class, 'renderAvatar']);
    Route::patch('/pitches/{id}/visibility', [PitchController::class, 'toggleVisibility']);
    Route::post('/pitches/{id}/send', [PitchController::class, 'sendToRecruiter']);
    Route::delete('/pitches/{id}', [PitchController::class, 'destroy']);
});

// --- Studio de création (brouillons scopés à l'utilisateur ; seule la lecture
// d'un aperçu partagé par lien est publique) ---
Route::middleware('auth:api')->prefix('me/studio')->group(function () {
    Route::get('/', [StudioController::class, 'index']);
    Route::put('/{format}', [StudioController::class, 'update'])->whereIn('format', StudioDocument::FORMATS);
    Route::post('/{format}/assist', [StudioController::class, 'assist'])->whereIn('format', StudioDocument::FORMATS)
        ->middleware('throttle:10,1');
    Route::post('/{format}/share', [StudioController::class, 'share'])->whereIn('format', StudioDocument::FORMATS);
    Route::delete('/{format}/share', [StudioController::class, 'unshare'])->whereIn('format', StudioDocument::FORMATS);
});
Route::get('/studio/shared/{token}', [StudioController::class, 'shared'])->middleware('throttle:60,1');

// --- Presentations (Créateur de Présentations & Schémas IA — aucune route
// publique, scopé à l'utilisateur authentifié comme Research/Pitches) ---
Route::middleware('auth:api')->group(function () {
    Route::get('/presentations', [PresentationsController::class, 'index']);
    // Goriya Docs (Présentations & Schémas IA) : réservé à Premium.
    Route::post('/presentations', [PresentationsController::class, 'store'])
        ->middleware('plan.feature:goriya_docs');
    Route::get('/presentations/{id}/export-pptx', [PresentationsController::class, 'exportPptx']);
    Route::get('/presentations/{id}', [PresentationsController::class, 'show']);
    Route::delete('/presentations/{id}', [PresentationsController::class, 'destroy']);
});

// --- Chat (GORIYA Chat — aucune route publique, scopé à l'utilisateur
// authentifié comme Research/Pitches/Presentations) ---
Route::middleware('auth:api')->group(function () {
    Route::get('/chat/threads', [ChatController::class, 'index']);
    Route::get('/chat/search', [ChatController::class, 'search']);
    Route::post('/chat/threads', [ChatController::class, 'store']);
    Route::get('/chat/threads/{id}', [ChatController::class, 'show']);
    Route::post('/chat/threads/{id}/messages', [ChatController::class, 'sendMessage']);
    Route::delete('/chat/threads/{id}', [ChatController::class, 'destroy']);
});

// --- CV Analysis — journal des analyses, lu par le back-office : réservé à
// l'administrateur comme les tables ci-dessus (les analyses sont enregistrées
// côté serveur par CvAnalysisLogService, pas par ces routes) ---
Route::middleware(['auth:api', 'role:ADMIN'])->group(function () {
    Route::get('/cv-analysis', [CvAnalysisController::class, 'index']);
    Route::get('/cv-analysis/paginate', [CvAnalysisController::class, 'paginate']);
    Route::get('/cv-analysis/{id}', [CvAnalysisController::class, 'show']);
    Route::post('/cv-analysis', [CvAnalysisController::class, 'store']);
    Route::patch('/cv-analysis/{id}', [CvAnalysisController::class, 'update']);
    Route::delete('/cv-analysis/{id}', [CvAnalysisController::class, 'destroy']);
});

// --- Newsletter (public) ---
Route::post('/newsletter/subscribe', [NewsletterController::class, 'subscribe']);

// --- Subscriptions ---
Route::get('/subscriptions/plans', [SubscriptionsController::class, 'plans']);
Route::get('/subscriptions/payment-gateways', [SubscriptionsController::class, 'paymentGateways']);
Route::get('/subscriptions/check/{userId}', [SubscriptionsController::class, 'check']);
Route::post('/subscriptions/subscribe', [SubscriptionsController::class, 'subscribe'])->middleware('auth:api');
Route::get('/subscriptions/me/{userId}', [SubscriptionsController::class, 'mySubscription'])->middleware('auth:api');
Route::delete('/subscriptions/me/{userId}', [SubscriptionsController::class, 'cancel'])->middleware('auth:api');
Route::get('/subscriptions/me/{userId}/transactions', [SubscriptionsController::class, 'transactions'])->middleware('auth:api');
Route::post('/subscriptions/checkout', [SubscriptionsController::class, 'checkout'])->middleware('auth:api');
Route::get('/subscriptions/checkout/verify/{transactionId}', [SubscriptionsController::class, 'verifyCheckout'])->middleware('auth:api');
// Public : la page de retour de paiement s'ouvre souvent dans un navigateur où
// l'utilisateur n'est pas connecté (retour depuis l'application Wave/Orange Money).
Route::get('/subscriptions/checkout/status/{reference}', [SubscriptionsController::class, 'checkoutStatus'])->middleware('throttle:120,1');

// Aperçu d'un code promo avant checkout (le checkout lui-même revalide et
// recalcule toujours côté serveur, voir SubscriptionService::checkout()).
Route::post('/promo-codes/validate', [PromoCodesController::class, 'validateCode'])->middleware('auth:api');
// Notification serveur-à-serveur Paiement Pro — authentifiée par jeton d'URL +
// recoupement de la Transaction (voir PaiementProWebhookController), pas par JWT.
Route::post('/webhooks/paiementpro', [PaiementProWebhookController::class, 'handle']);
Route::get('/webhooks/paiementpro', [PaiementProWebhookController::class, 'handle']);
Route::get('/subscriptions/admin/stats', [SubscriptionsController::class, 'adminStats'])->middleware(['auth:api', 'role:ADMIN']);
Route::get('/subscriptions/admin/all', [SubscriptionsController::class, 'adminAll'])->middleware(['auth:api', 'role:ADMIN']);
Route::get('/subscriptions/admin/revenue-trend', [SubscriptionsController::class, 'adminRevenueTrend'])->middleware(['auth:api', 'role:ADMIN']);
Route::get('/subscriptions/admin/subscriptions-trend', [SubscriptionsController::class, 'adminSubscriptionsTrend'])->middleware(['auth:api', 'role:ADMIN']);

// --- Anonymous Usage (entièrement public) ---
Route::post('/anonymous-usage/consume', [AnonymousUsageController::class, 'consume']);
Route::get('/anonymous-usage/status', [AnonymousUsageController::class, 'status']);

// --- Messages & Notifications (réel, scopé à l'utilisateur courant — sans
// rapport avec /admin/messages|notifications qui restent un stub Cache) ---
Route::middleware('auth:api')->group(function () {
    Route::get('/messages/conversations', [MessagesController::class, 'conversations']);
    Route::post('/messages/conversations', [MessagesController::class, 'createConversation']);
    Route::get('/messages/conversations/{conversationId}/messages', [MessagesController::class, 'messages']);
    Route::post('/messages/conversations/{conversationId}/messages', [MessagesController::class, 'store']);
    Route::put('/messages/conversations/{conversationId}/read', [MessagesController::class, 'markRead']);
    Route::put('/messages/conversations/{conversationId}/unread', [MessagesController::class, 'markUnread']);
    Route::put('/messages/conversations/{conversationId}/star', [MessagesController::class, 'star']);
    Route::delete('/messages/conversations/{conversationId}', [MessagesController::class, 'destroy']);

    Route::get('/notifications', [NotificationsController::class, 'index']);
    Route::put('/notifications/read-all', [NotificationsController::class, 'markAllRead']);
    Route::get('/notifications/settings', [NotificationsController::class, 'settings']);
    Route::put('/notifications/settings', [NotificationsController::class, 'updateSettings']);
    Route::put('/notifications/{id}/read', [NotificationsController::class, 'markRead']);
    Route::delete('/notifications/{id}', [NotificationsController::class, 'destroy']);

    Route::post('/device-tokens', [DeviceTokensController::class, 'store']);
    Route::delete('/device-tokens/{token}', [DeviceTokensController::class, 'destroy']);
});

// --- Dashboard (scopé au rôle de l'utilisateur authentifié — étudiant/
// entreprise/admin ; voir DashboardService::getStatsForUser()) ---
Route::middleware('auth:api')->group(function () {
    Route::get('/dashboard/stats', [DashboardController::class, 'stats']);
    Route::get('/dashboard/performance', [DashboardController::class, 'performance']);
    Route::get('/dashboard/recent-applications', [DashboardController::class, 'recentApplications']);
    Route::get('/dashboard/recommended-jobs', [DashboardController::class, 'recommendedJobs']);
    Route::get('/dashboard/profile-views', [DashboardController::class, 'profileViews']);
    Route::get('/dashboard/recommendations', [DashboardController::class, 'recommendations']);

    Route::get('/career-dashboard', [CareerDashboardController::class, 'show']);
});

// --- Analytics (admin uniquement) ---
Route::middleware(['auth:api', 'role:ADMIN'])->group(function () {
    Route::get('/analytics', [AnalyticsController::class, 'index']);
    Route::get('/analytics/evolution', [AnalyticsController::class, 'evolution']);
    Route::get('/analytics/activity', [AnalyticsController::class, 'activity']);
    Route::get('/analytics/kpis', [AnalyticsController::class, 'kpis']);
    Route::get('/analytics/monthly-activity', [AnalyticsController::class, 'monthlyActivity']);
    Route::get('/analytics/user-distribution', [AnalyticsController::class, 'userDistribution']);
    Route::get('/analytics/export', [AnalyticsController::class, 'export']);
});

// --- Admin: Auth (mostly public / any-authenticated-user ; seule /admin/users
// est role-gated — parité avec AdminAuthController, qui n'a pas de @Roles au
// niveau classe contrairement aux autres contrôleurs Admin) ---
Route::post('/admin/auth/login', [AdminAuthController::class, 'login']);
Route::post('/admin/auth/logout', [AdminAuthController::class, 'logout']);
Route::post('/admin/auth/verify-otp', [AdminAuthController::class, 'verifyOtp']);
Route::post('/admin/auth/google', [AdminAuthController::class, 'googleLogin']);
Route::post('/admin/auth/refresh', [AdminAuthController::class, 'refresh'])->middleware('auth:api');
Route::get('/admin/auth/profile', [AdminAuthController::class, 'profile'])->middleware('auth:api');
Route::put('/admin/user/profile', [AdminAuthController::class, 'updateProfile'])->middleware('auth:api');
Route::post('/admin/user/avatar', [AdminAuthController::class, 'uploadAvatar'])->middleware('auth:api');
Route::post('/admin/users', [AdminAuthController::class, 'register'])->middleware(['auth:api', 'role:ADMIN']);

// --- Admin: Students / Companies / Job Offers + Candidatures / Planning /
// Dashboard / Analytics (tous role:ADMIN). Segments statiques (paginate,
// stats, sectors, export) déclarés avant les wildcards {id}/{companyId}/
// {jobId} pour le même verbe HTTP — même règle que partout ailleurs dans ce
// fichier.
Route::middleware(['auth:api', 'role:ADMIN'])->group(function () {
    Route::get('/admin/students/paginate', [AdminStudentsController::class, 'paginate']);
    Route::get('/admin/students/stats', [AdminStudentsController::class, 'stats']);
    Route::get('/admin/students/export', [AdminStudentsController::class, 'export']);
    Route::get('/admin/students/{id}', [AdminStudentsController::class, 'show']);
    Route::post('/admin/students', [AdminStudentsController::class, 'store']);
    Route::patch('/admin/students/{id}', [AdminStudentsController::class, 'update']);
    Route::patch('/admin/students/{id}/status', [AdminStudentsController::class, 'updateStatus']);
    Route::delete('/admin/students/{id}', [AdminStudentsController::class, 'destroy']);

    Route::get('/admin/companies/paginate', [AdminCompaniesController::class, 'paginate']);
    Route::get('/admin/companies/stats', [AdminCompaniesController::class, 'stats']);
    Route::get('/admin/companies/sectors', [AdminCompaniesController::class, 'sectors']);
    Route::post('/admin/companies', [AdminCompaniesController::class, 'store']);
    Route::post('/admin/companies/{companyId}/follow', [AdminCompaniesController::class, 'follow']);
    Route::delete('/admin/companies/{companyId}/follow', [AdminCompaniesController::class, 'unfollow']);
    Route::get('/admin/companies/{companyId}/jobs', [AdminCompaniesController::class, 'companyJobs']);
    Route::get('/admin/companies/{id}', [AdminCompaniesController::class, 'show']);
    Route::patch('/admin/companies/{id}', [AdminCompaniesController::class, 'update']);
    Route::patch('/admin/companies/{id}/status', [AdminCompaniesController::class, 'updateStatus']);
    Route::delete('/admin/companies/{id}', [AdminCompaniesController::class, 'destroy']);

    Route::get('/admin/job-offers/paginate', [AdminJobsController::class, 'paginateJobOffers']);
    Route::get('/admin/job-offers/stats', [AdminJobsController::class, 'jobStats']);
    Route::get('/admin/job-offers/sectors', [AdminJobsController::class, 'jobSectors']);
    Route::post('/admin/job-offers', [AdminJobsController::class, 'storeJobOffer']);
    Route::post('/admin/job-offers/{jobId}/apply', [AdminJobsController::class, 'applyToJob']);
    Route::post('/admin/job-offers/{jobId}/save', [AdminJobsController::class, 'saveJob']);
    Route::delete('/admin/job-offers/{jobId}/save', [AdminJobsController::class, 'unsaveJob']);
    Route::get('/admin/job-offers/{id}', [AdminJobsController::class, 'showJobOffer']);
    Route::patch('/admin/job-offers/{id}', [AdminJobsController::class, 'updateJobOffer']);
    Route::patch('/admin/job-offers/{id}/status', [AdminJobsController::class, 'updateJobStatus']);
    Route::delete('/admin/job-offers/{id}', [AdminJobsController::class, 'destroyJobOffer']);

    Route::get('/admin/candidatures/paginate', [AdminJobsController::class, 'paginateCandidatures']);
    Route::get('/admin/candidatures/stats', [AdminJobsController::class, 'candidatureStats']);
    Route::get('/admin/candidatures/{id}', [AdminJobsController::class, 'showCandidature']);
    Route::patch('/admin/candidatures/{id}/status', [AdminJobsController::class, 'updateCandidatureStatus']);
    Route::delete('/admin/candidatures/{id}', [AdminJobsController::class, 'destroyCandidature']);

    Route::get('/admin/planning/stats', [AdminPlanningController::class, 'stats']);
    Route::get('/admin/planning/upcoming', [AdminPlanningController::class, 'upcoming']);
    Route::get('/admin/planning/events', [AdminPlanningController::class, 'events']);
    Route::get('/admin/planning/events/{id}', [AdminPlanningController::class, 'showEvent']);
    Route::post('/admin/planning/events', [AdminPlanningController::class, 'storeEvent']);
    Route::patch('/admin/planning/events/{id}', [AdminPlanningController::class, 'updateEvent']);
    Route::delete('/admin/planning/events/{id}', [AdminPlanningController::class, 'destroyEvent']);

    Route::get('/admin/dashboard/stats', [AdminDashboardController::class, 'stats']);
    Route::get('/admin/dashboard/performance', [AdminDashboardController::class, 'performance']);
    Route::get('/admin/dashboard/recent-applications', [AdminDashboardController::class, 'recentApplications']);
    Route::get('/admin/dashboard/recommended-jobs', [AdminDashboardController::class, 'recommendedJobs']);
    Route::get('/admin/dashboard/profile-views', [AdminDashboardController::class, 'profileViews']);

    Route::get('/admin/analytics', [AdminAnalyticsController::class, 'index']);
    Route::get('/admin/analytics/evolution', [AdminAnalyticsController::class, 'evolution']);
    Route::get('/admin/analytics/activity', [AdminAnalyticsController::class, 'activity']);
    Route::get('/admin/analytics/kpis', [AdminAnalyticsController::class, 'kpis']);
    Route::get('/admin/analytics/export', [AdminAnalyticsController::class, 'export']);

    // --- Admin: Portfolios (Phase 7B) ---
    Route::get('/admin/portfolios/stats', [AdminPortfoliosController::class, 'stats']);
    Route::get('/admin/portfolios/paginate', [AdminPortfoliosController::class, 'paginate']);
    Route::get('/admin/portfolios/featured', [AdminPortfoliosController::class, 'featured']);
    Route::get('/admin/portfolios/categories', [AdminPortfoliosController::class, 'categories']);
    Route::get('/admin/portfolios/{id}', [AdminPortfoliosController::class, 'show']);
    Route::patch('/admin/portfolios/{id}/feature', [AdminPortfoliosController::class, 'feature']);
    Route::delete('/admin/portfolios/{id}', [AdminPortfoliosController::class, 'destroy']);

    // --- Admin: AI — CV analysis / interview simulation / matching / scoring (Phase 7B) ---
    Route::get('/admin/cv-analysis/stats', [AdminAiController::class, 'cvStats']);
    Route::get('/admin/cv-analysis/recent', [AdminAiController::class, 'recentCvAnalysis']);
    Route::get('/admin/cv-analysis/recommendations', [AdminAiController::class, 'cvRecommendations']);
    Route::get('/admin/cv-analysis/{id}/file', [AdminAiController::class, 'downloadCvFile']);
    Route::get('/admin/cv-analysis/{id}', [AdminAiController::class, 'showCvAnalysis']);
    Route::post('/admin/cv/analyze', [AdminAiController::class, 'analyzeCv']);
    Route::post('/admin/cv/upload', [AdminAiController::class, 'uploadCv']);
    Route::delete('/admin/cv-analysis/{id}', [AdminAiController::class, 'destroyCvAnalysis']);

    Route::get('/admin/interview-simulation/stats', [AdminAiController::class, 'interviewStats']);
    Route::get('/admin/interview-simulation/sessions', [AdminAiController::class, 'interviewSessions']);
    Route::get('/admin/interview-simulation/active', [AdminAiController::class, 'activeInterviewSessions']);
    Route::get('/admin/interview-simulation/history', [AdminAiController::class, 'interviewHistory']);
    Route::get('/admin/interview-simulation/sessions/{id}', [AdminAiController::class, 'showInterviewSession']);
    Route::post('/admin/interview-simulation/start', [AdminAiController::class, 'startInterview']);
    Route::patch('/admin/interview-simulation/sessions/{sessionId}/end', [AdminAiController::class, 'endInterview']);
    Route::delete('/admin/interview-simulation/sessions/{id}', [AdminAiController::class, 'destroyInterviewSession']);

    Route::get('/admin/matching/stats', [AdminAiController::class, 'matchingStats']);
    Route::get('/admin/matching/recent', [AdminAiController::class, 'recentMatching']);
    Route::get('/admin/matching/algorithms', [AdminAiController::class, 'matchingAlgorithms']);
    Route::get('/admin/matching/activity', [AdminAiController::class, 'matchingActivity']);
    Route::post('/admin/matching/trigger', [AdminAiController::class, 'triggerMatching']);
    Route::patch('/admin/matching/{id}/status', [AdminAiController::class, 'updateMatchingStatus']);

    Route::get('/admin/scoring/stats', [AdminAiController::class, 'scoringStats']);
    Route::get('/admin/scoring/criteria', [AdminAiController::class, 'scoringCriteria']);
    Route::get('/admin/scoring/performance', [AdminAiController::class, 'scoringPerformance']);
    Route::get('/admin/scoring/recent', [AdminAiController::class, 'recentScoring']);
    Route::get('/admin/scoring/{id}', [AdminAiController::class, 'showScoringResult']);
    Route::post('/admin/scoring/analyze', [AdminAiController::class, 'analyzeScoring']);
    Route::patch('/admin/scoring/criteria', [AdminAiController::class, 'updateScoringCriteria']);

    // --- Admin: System — messaging / notifications / search / settings (Phase 7B) ---
    Route::get('/admin/messages/conversations', [AdminSystemController::class, 'conversations']);
    Route::get('/admin/messages/conversations/{conversationId}/messages', [AdminSystemController::class, 'conversationMessages']);
    Route::post('/admin/messages/conversations/{conversationId}/messages', [AdminSystemController::class, 'sendConversationMessage']);
    Route::put('/admin/messages/conversations/{conversationId}/read', [AdminSystemController::class, 'markConversationAsRead']);
    Route::post('/admin/messages/conversations', [AdminSystemController::class, 'createConversation']);

    Route::get('/admin/notifications', [AdminSystemController::class, 'notifications']);
    Route::put('/admin/notifications/read-all', [AdminSystemController::class, 'markAllNotificationsAsRead']);
    Route::put('/admin/notifications/settings', [AdminSystemController::class, 'updateNotificationSettings']);
    Route::put('/admin/notifications/{notificationId}/read', [AdminSystemController::class, 'markNotificationAsRead']);

    Route::get('/admin/search/candidates', [AdminSystemController::class, 'searchCandidates']);
    Route::get('/admin/search/offers', [AdminSystemController::class, 'searchOffers']);
    Route::get('/admin/search/filters', [AdminSystemController::class, 'searchFilters']);
    Route::get('/admin/search/export', [AdminSystemController::class, 'exportSearch']);
    Route::get('/admin/search', [AdminSystemController::class, 'search']);

    Route::get('/admin/settings/email', [AdminSystemController::class, 'emailSettings']);
    Route::patch('/admin/settings/email', [AdminSystemController::class, 'updateEmailSettings']);
    Route::post('/admin/settings/email/test', [AdminSystemController::class, 'testEmailSettings']);
    Route::get('/admin/settings', [AdminSystemController::class, 'settings']);
    Route::patch('/admin/settings', [AdminSystemController::class, 'updateSettings']);

    // --- Admin: Audit Logs — qui a fait quoi dans le système ---
    Route::get('/admin/audit-logs/paginate', [AdminAuditLogsController::class, 'paginate']);
    Route::get('/admin/audit-logs/actions', [AdminAuditLogsController::class, 'actions']);
    Route::get('/admin/audit-logs/{id}', [AdminAuditLogsController::class, 'show']);

    // --- Admin: Potentiels Partenaires — fiches d'entreprises ciblées pour
    // les campagnes de mailing partenariat. Segments statiques déclarés
    // avant les wildcards {id}, même règle que le reste du fichier.
    Route::get('/admin/potential-partners/paginate', [AdminPotentialPartnersController::class, 'paginate']);
    Route::get('/admin/potential-partners/stats', [AdminPotentialPartnersController::class, 'stats']);
    Route::get('/admin/potential-partners/filters', [AdminPotentialPartnersController::class, 'filters']);
    Route::post('/admin/potential-partners/import', [AdminPotentialPartnersController::class, 'import']);
    Route::post('/admin/potential-partners', [AdminPotentialPartnersController::class, 'store']);
    Route::get('/admin/potential-partners/{id}', [AdminPotentialPartnersController::class, 'show']);
    Route::patch('/admin/potential-partners/{id}', [AdminPotentialPartnersController::class, 'update']);
    Route::patch('/admin/potential-partners/{id}/status', [AdminPotentialPartnersController::class, 'updateStatus']);
    Route::delete('/admin/potential-partners/{id}', [AdminPotentialPartnersController::class, 'destroy']);

    // --- Admin: Campagnes de mailing vers les partenaires potentiels ---
    Route::get('/admin/mail-campaigns/paginate', [AdminMailCampaignsController::class, 'paginate']);
    Route::get('/admin/mail-campaigns/preview-recipients', [AdminMailCampaignsController::class, 'previewRecipients']);
    Route::post('/admin/mail-campaigns', [AdminMailCampaignsController::class, 'store']);
    Route::get('/admin/mail-campaigns/{id}', [AdminMailCampaignsController::class, 'show']);
    Route::patch('/admin/mail-campaigns/{id}', [AdminMailCampaignsController::class, 'update']);
    Route::delete('/admin/mail-campaigns/{id}', [AdminMailCampaignsController::class, 'destroy']);
    Route::post('/admin/mail-campaigns/{id}/test-send', [AdminMailCampaignsController::class, 'testSend']);
    Route::post('/admin/mail-campaigns/{id}/send', [AdminMailCampaignsController::class, 'send']);
    Route::get('/admin/mail-campaigns/{id}/recipients', [AdminMailCampaignsController::class, 'recipients']);

    // --- Admin: Promotions — campagnes de codes promo, codes, influenceurs
    // et leurs versements de commission. Segments statiques avant les
    // wildcards {id}, même règle que le reste du fichier.
    Route::get('/admin/promo-campaigns/paginate', [AdminPromoCampaignsController::class, 'paginate']);
    Route::get('/admin/promo-campaigns/stats', [AdminPromoCampaignsController::class, 'stats']);
    Route::post('/admin/promo-campaigns', [AdminPromoCampaignsController::class, 'store']);
    Route::get('/admin/promo-campaigns/{id}', [AdminPromoCampaignsController::class, 'show']);
    Route::patch('/admin/promo-campaigns/{id}', [AdminPromoCampaignsController::class, 'update']);
    Route::delete('/admin/promo-campaigns/{id}', [AdminPromoCampaignsController::class, 'destroy']);

    Route::get('/admin/promo-codes/paginate', [AdminPromoCodesController::class, 'paginate']);
    Route::post('/admin/promo-codes/generate', [AdminPromoCodesController::class, 'generate']);
    Route::post('/admin/promo-codes', [AdminPromoCodesController::class, 'store']);
    Route::get('/admin/promo-codes/{id}', [AdminPromoCodesController::class, 'show']);
    Route::patch('/admin/promo-codes/{id}', [AdminPromoCodesController::class, 'update']);
    Route::delete('/admin/promo-codes/{id}', [AdminPromoCodesController::class, 'destroy']);
    Route::get('/admin/promo-codes/{id}/redemptions', [AdminPromoCodesController::class, 'redemptions']);

    Route::get('/admin/influencers/paginate', [AdminInfluencersController::class, 'paginate']);
    Route::post('/admin/influencers', [AdminInfluencersController::class, 'store']);
    Route::get('/admin/influencers/{id}', [AdminInfluencersController::class, 'show']);
    Route::patch('/admin/influencers/{id}', [AdminInfluencersController::class, 'update']);
    Route::delete('/admin/influencers/{id}', [AdminInfluencersController::class, 'destroy']);
    Route::get('/admin/influencers/{id}/balance', [AdminInfluencersController::class, 'balance']);
    Route::get('/admin/influencers/{id}/redemptions', [AdminInfluencersController::class, 'redemptions']);

    Route::get('/admin/influencer-payouts/paginate', [AdminInfluencerPayoutsController::class, 'paginate']);
    Route::post('/admin/influencer-payouts', [AdminInfluencerPayoutsController::class, 'store']);
    Route::get('/admin/influencer-payouts/{id}', [AdminInfluencerPayoutsController::class, 'show']);
    Route::patch('/admin/influencer-payouts/{id}', [AdminInfluencerPayoutsController::class, 'update']);
});

// --- Partenaires potentiels : lien de désabonnement des campagnes (public,
// protégé par la signature de l'URL — voir PartnerCampaignMail) ---
Route::get('/partners/{partner}/unsubscribe', [PartnerUnsubscribeController::class, 'unsubscribe'])
    ->name('partners.unsubscribe')
    ->middleware('signed');
