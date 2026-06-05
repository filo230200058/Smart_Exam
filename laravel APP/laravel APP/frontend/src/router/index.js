import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import LoginPage from '../views/auth/LoginPage.vue'
import RegisterPage from '../views/auth/RegisterPage.vue'
import AdminDashboard from '../views/admin/AdminDashboard.vue'
import StudentLayout from '../views/student/StudentLayout.vue'
import StudentHome from '../views/student/StudentHome.vue'
import StudentCourses from '../views/student/StudentCourses.vue'
import ExamPage from '../views/student/ExamPage.vue'
import DoctorLayout from '../views/doctor/DoctorLayout.vue'
import DoctorHomePage from '../views/doctor/DoctorHomePage.vue'
import DoctorExamsPage from '../views/doctor/DoctorExamsPage.vue'
import DoctorExamFormPage from '../views/doctor/DoctorExamFormPage.vue'
import DoctorSubmissionsPage from '../views/doctor/DoctorSubmissionsPage.vue'
import DoctorStudentsPage from '../views/doctor/DoctorStudentsPage.vue'
import DoctorResultsPage from '../views/doctor/DoctorResultsPage.vue'
import DoctorAlertsPage from '../views/doctor/DoctorAlertsPage.vue'

const routes = [
  { path: '/login', name: 'login', component: LoginPage, meta: { guest: true } },
  { path: '/register', name: 'register', component: RegisterPage, meta: { guest: true } },
  { path: '/admin', component: AdminDashboard, meta: { auth: true, roles: ['admin'] } },
  {
    path: '/doctor',
    component: DoctorLayout,
    meta: { auth: true, roles: ['doctor'] },
    children: [
      { path: '', name: 'doctor-home', component: DoctorHomePage, meta: { breadcrumb: 'Dashboard' } },
      { path: 'exams', name: 'doctor-exams', component: DoctorExamsPage, meta: { breadcrumb: 'Exams' } },
      { path: 'exams/create', name: 'doctor-exams-create', component: DoctorExamFormPage, meta: { breadcrumb: 'Create Exam' } },
      { path: 'exams/:id/edit', name: 'doctor-exams-edit', component: DoctorExamFormPage, meta: { breadcrumb: 'Edit Exam' } },
      { path: 'submissions', name: 'doctor-submissions', component: DoctorSubmissionsPage, meta: { breadcrumb: 'Submissions' } },
      { path: 'students', name: 'doctor-students', component: DoctorStudentsPage, meta: { breadcrumb: 'Students' } },
      { path: 'results', name: 'doctor-results', component: DoctorResultsPage, meta: { breadcrumb: 'Results & Analytics' } },
      { path: 'alerts', name: 'doctor-alerts', component: DoctorAlertsPage, meta: { breadcrumb: 'AI Alerts' } },
    ],
  },
  {
    path: '/student',
    component: StudentLayout,
    meta: { auth: true, roles: ['student'] },
    children: [
      { path: '', name: 'student-home', component: StudentHome },
      { path: 'courses', name: 'student-courses', component: StudentCourses },
    ]
  },
  { path: '/student/exams/:id', component: ExamPage, meta: { auth: true, roles: ['student'] } },
  { path: '/', redirect: '/login' },
]

const router = createRouter({ history: createWebHistory(), routes })

router.beforeEach(async (to) => {
  const auth = useAuthStore()
  if (!auth.initialized) await auth.bootstrap()

  if (to.meta.auth && !auth.isAuthenticated) return '/login'
  if (to.meta.guest && auth.isAuthenticated) return `/${auth.user.role.slug}`
  if (to.meta.roles && !to.meta.roles.includes(auth.user?.role?.slug)) return '/login'
})

export default router
