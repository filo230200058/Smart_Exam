<script setup>
import { ref, onMounted, computed } from 'vue'
import api from '../../lib/api'

const alerts = ref([])
const loading = ref(true)

const viewingAlert = ref(null)

onMounted(async () => {
  try {
    const { data } = await api.get('/doctor/alerts')
    alerts.value = data.data || []
  } catch (err) {
    console.error('Failed to fetch alerts', err)
  } finally {
    // Inject some mock data if empty (for demonstration)
    if (alerts.value.length === 0) {
      alerts.value = [
        {
          id: 1,
          mock: true,
          student: { name: 'Eslam Ahmed', email: 'eslam@example.com' },
          exam: { title: 'Web Engineering Final' },
          violation_type: 'Multiple faces detected',
          confidence_score: '96.50',
          screenshot_url: 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?ixlib=rb-4.0.3&auto=format&fit=crop&w=600&q=80',
          is_reviewed: false,
          status: 'pending',
          created_at: new Date().toISOString()
        },
        {
          id: 2,
          mock: true,
          student: { name: 'Mona Adel', email: 'mona@example.com' },
          exam: { title: 'Database Systems Midterm' },
          violation_type: 'Mobile phone detected',
          confidence_score: '92.10',
          screenshot_url: 'https://images.unsplash.com/photo-1511367461989-f85a21fda167?ixlib=rb-4.0.3&auto=format&fit=crop&w=600&q=80',
          is_reviewed: true,
          status: 'flagged',
          created_at: new Date(Date.now() - 3600000).toISOString()
        },
        {
          id: 3,
          mock: true,
          student: { name: 'Omar Yasser', email: 'omar@example.com' },
          exam: { title: 'AI Ethics Quiz' },
          violation_type: 'Looking away repeatedly',
          confidence_score: '88.00',
          screenshot_url: 'https://images.unsplash.com/photo-1522202176988-66273c2fd55f?ixlib=rb-4.0.3&auto=format&fit=crop&w=600&q=80',
          is_reviewed: true,
          status: 'false_alarm',
          created_at: new Date(Date.now() - 7200000).toISOString()
        }
      ]
    }
    loading.value = false
  }
})

const unreviewedCount = computed(() => alerts.value.filter(a => !a.is_reviewed).length)

function viewEvidence(alert) {
  viewingAlert.value = alert
}

function closeEvidence() {
  viewingAlert.value = null
}

function getEvidenceUrl(url) {
  if (!url) return '/images/placeholder-evidence.jpg'
  if (url.startsWith('http')) return url
  return 'http://localhost:8000' + url
}

async function reviewAlert(alert, status) {
  try {
    // If it's a mock alert (no DB id), just update state
    if (alert.mock) {
        alert.is_reviewed = true
        alert.status = status
        closeEvidence()
        return
    }

    const { data } = await api.post(`/doctor/alerts/${alert.id}/review`, { status })
    
    // Update local list alert values
    const index = alerts.value.findIndex(a => a.id === alert.id)
    if (index !== -1) {
      alerts.value[index].is_reviewed = true
      alerts.value[index].status = status
    }
    
    closeEvidence()
    window.alert(status === 'false_alarm' 
      ? '✅ Alert marked as False Alarm! The student\'s exam has been unlocked successfully.'
      : '⚠️ Alert confirmed as Flagged Violation. Exam remains closed.')
  } catch (err) {
    console.error('Failed to review alert', err)
    window.alert('Failed to update status.')
  }
}

function formatDate(dateStr) {
  const d = new Date(dateStr)
  return d.toLocaleString('en-US', { hour: 'numeric', minute: '2-digit', hour12: true, month: 'short', day: 'numeric' })
}

function getViolationColor(type) {
  if (type.toLowerCase().includes('phone')) return 'text-red-600 bg-red-100'
  if (type.toLowerCase().includes('multiple')) return 'text-orange-600 bg-orange-100'
  return 'text-amber-600 bg-amber-100'
}

function getStatusClass(alert) {
  if (!alert.is_reviewed) return 'text-amber-600 font-bold bg-amber-50 px-2 py-1 rounded'
  if (alert.status === 'false_alarm') return 'text-green-600 font-semibold bg-green-50 px-2 py-1 rounded'
  return 'text-red-600 font-semibold bg-red-50 px-2 py-1 rounded'
}

function getStatusLabel(alert) {
  if (!alert.is_reviewed) return '⚠️ Pending Review '
  if (alert.status === 'false_alarm') return '✅ Dismissed '
  return '🚨 Flagged '
}
</script>

<template>
  <div class="page">
    <div class="header-area">
      <div>
        <h2>AI Proctoring Alerts</h2>
        <p class="subtitle">Real-time monitoring alerts powered by Computer Vision AI.</p>
      </div>
      <div class="stats-badge" v-if="unreviewedCount > 0">
        {{ unreviewedCount }} Unresolved Alerts
      </div>
    </div>

    <div v-if="loading" class="text-center p-10 text-gray-500">
      Loading AI Alerts...
    </div>

    <div v-else class="alerts-grid">
      <div v-for="alert in alerts" :key="alert.id" class="alert-card" :class="{'reviewed': alert.is_reviewed}">
        <div class="alert-header">
          <div class="student-info">
            <div class="avatar">{{ alert.student.name.substring(0, 2).toUpperCase() }}</div>
            <div>
              <h4 class="name">{{ alert.student.name }}</h4>
              <span class="exam-name">{{ alert.exam.title }}</span>
            </div>
          </div>
          <div class="time">{{ formatDate(alert.created_at) }}</div>
        </div>
        
        <div class="alert-body">
          <div class="violation-badge" :class="getViolationColor(alert.violation_type)">
            🚨 {{ alert.violation_type }}
          </div>
          
          <div class="confidence">
            <span class="label">AI Confidence:</span>
            <div class="progress-bar">
              <div class="fill" :style="{ width: alert.confidence_score + '%' }" :class="{'bg-red-500': alert.confidence_score > 90, 'bg-amber-500': alert.confidence_score <= 90}"></div>
            </div>
            <span class="score">{{ alert.confidence_score }}%</span>
          </div>
        </div>

        <div class="alert-footer">
          <span class="status" :class="getStatusClass(alert)">
            {{ getStatusLabel(alert) }}
          </span>
          <button @click="viewEvidence(alert)" class="evidence-btn">
            View Evidence
          </button>
        </div>
      </div>
      
      <div v-if="alerts.length === 0" class="empty-state">
        <div class="icon">🛡️</div>
        <h3>All clear!</h3>
        <p>No cheating alerts detected by the AI.</p>
      </div>
    </div>

    <!-- Evidence Modal -->
    <div v-if="viewingAlert" class="modal-overlay" @click.self="closeEvidence">
      <div class="modal-content animate-fade">
        <div class="modal-header">
          <h3>Incident Evidence</h3>
          <button @click="closeEvidence" class="close-btn">✖</button>
        </div>
        
        <div class="modal-body">
          <div class="evidence-layout">
            <div class="evidence-details">
              <div class="detail-group">
                <label>Student</label>
                <div class="value font-bold">{{ viewingAlert.student.name }}</div>
              </div>
              <div class="detail-group">
                <label>Exam</label>
                <div class="value">{{ viewingAlert.exam.title }}</div>
              </div>
              <div class="detail-group">
                <label>Violation Type</label>
                <div class="value text-red-600 font-bold flex items-center gap-2">
                  <span class="material-icons text-sm">warning</span> 
                  {{ viewingAlert.violation_type }}
                </div>
              </div>
              <div class="detail-group">
                <label>AI Certainty</label>
                <div class="value text-2xl font-black" :class="viewingAlert.confidence_score > 90 ? 'text-red-500' : 'text-orange-500'">
                  {{ viewingAlert.confidence_score }}%
                </div>
              </div>
              
              <div class="action-area mt-6" v-if="!viewingAlert.is_reviewed || viewingAlert.status === 'pending'">
                <button @click="reviewAlert(viewingAlert, 'false_alarm')" class="resolve-btn" style="background: #16a34a;">
                  ✅ Dismiss
                </button>
                <button @click="reviewAlert(viewingAlert, 'flagged')" class="flag-btn" style="color: #dc2626; border-color: #fca5a5;">
                  ⚠️ Flag Violation
                </button>
              </div>
              <div v-else class="resolved-notice" :style="{background: viewingAlert.status === 'false_alarm' ? '#f0fdf4' : '#fef2f2', color: viewingAlert.status === 'false_alarm' ? '#166534' : '#991b1b', borderColor: viewingAlert.status === 'false_alarm' ? '#bbf7d0' : '#fecaca'}">
                {{ viewingAlert.status === 'false_alarm' ? '✅ Marked as False Alarm (Exam Unlocked)' : '🚨 Confirmed Cheating Violation (Exam Remains Closed)' }}
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.page { display: flex; flex-direction: column; gap: 20px; }
.header-area { display: flex; justify-content: space-between; align-items: flex-end; padding-bottom: 15px; border-bottom: 1px solid #e2e8f0; }
h2 { margin: 0; font-size: 24px; color: #0f172a; }
.subtitle { margin: 5px 0 0 0; color: #64748b; font-size: 14px; }

.stats-badge { background: #fee2e2; color: #dc2626; padding: 6px 12px; border-radius: 20px; font-weight: bold; font-size: 13px; animation: pulse-bg 2s infinite; }
@keyframes pulse-bg { 0%, 100% { opacity: 1; } 50% { opacity: 0.8; } }

.alerts-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(340px, 1fr)); gap: 20px; }

.alert-card { background: white; border: 1px solid #e2e8f0; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05); transition: transform 0.2s, box-shadow 0.2s; display: flex; flex-direction: column; }
.alert-card:hover { transform: translateY(-3px); box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1); }
.alert-card.reviewed { opacity: 0.7; filter: grayscale(50%); border-color: #cbd5e1; box-shadow: none; }
.alert-card.reviewed:hover { transform: none; box-shadow: none; }

.alert-header { padding: 16px; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: flex-start; background: #f8fafc; }
.student-info { display: flex; gap: 12px; align-items: center; }
.avatar { width: 40px; height: 40px; background: #1e3a8a; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 14px; }
.name { margin: 0; font-size: 15px; color: #0f172a; }
.exam-name { font-size: 12px; color: #64748b; }
.time { font-size: 11px; color: #94a3b8; font-weight: 500; }

.alert-body { padding: 16px; flex-grow: 1; display: flex; flex-direction: column; gap: 15px; }
.violation-badge { padding: 6px 10px; border-radius: 6px; font-size: 13px; font-weight: 600; display: inline-flex; width: fit-content; }

.confidence { display: flex; align-items: center; gap: 10px; }
.label { font-size: 12px; color: #64748b; font-weight: 500; }
.progress-bar { flex-grow: 1; height: 6px; background: #e2e8f0; border-radius: 3px; overflow: hidden; }
.fill { height: 100%; transition: width 1s ease-in-out; }
.score { font-size: 13px; font-weight: bold; color: #334155; width: 40px; text-align: right; }

.alert-footer { padding: 12px 16px; border-top: 1px solid #f1f5f9; background: #fafbfc; display: flex; justify-content: space-between; align-items: center; }
.status { font-size: 12px; }
.evidence-btn { background: #0f172a; color: white; border: none; padding: 6px 14px; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer; transition: background 0.2s; }
.evidence-btn:hover { background: #334155; }

.empty-state { grid-column: 1 / -1; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 60px 20px; background: white; border-radius: 12px; border: 1px dashed #cbd5e1; color: #64748b; }
.empty-state .icon { font-size: 48px; margin-bottom: 15px; }
.empty-state h3 { margin: 0 0 5px 0; color: #0f172a; font-size: 18px; }

/* Modal Styles */
.modal-overlay { position: fixed; inset: 0; background: rgba(15, 23, 42, 0.85); backdrop-filter: blur(4px); display: flex; align-items: center; justify-content: center; z-index: 1000; padding: 20px; }
.modal-content { background: white; border-radius: 16px; width: 100%; max-width: 480px; max-height: 90vh; display: flex; flex-direction: column; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); overflow: hidden; }
.modal-header { padding: 20px 24px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; background: #f8fafc; }
.modal-header h3 { margin: 0; font-size: 20px; color: #0f172a; }
.close-btn { background: transparent; border: none; font-size: 24px; color: #64748b; cursor: pointer; line-height: 1; }
.close-btn:hover { color: #0f172a; }

.modal-body { padding: 0; overflow-y: auto; background: #f8fafc; }
.evidence-layout { display: flex; flex-direction: column; }

.evidence-image-container { position: relative; background: #000; display: flex; align-items: center; justify-content: center; min-height: 300px; overflow: hidden; }
.evidence-image { width: 100%; height: 100%; object-fit: contain; }

/* AI Scanning Effect */
.scan-line { position: absolute; top: 0; left: 0; right: 0; height: 2px; background: rgba(239, 68, 68, 0.8); box-shadow: 0 0 10px 2px rgba(239, 68, 68, 0.5); animation: scan 3s linear infinite; }
@keyframes scan { 0% { top: 0; } 100% { top: 100%; } }

.bounding-box { position: absolute; border: 2px solid #ef4444; background: rgba(239, 68, 68, 0.1); width: 100px; height: 150px; top: 50%; left: 40%; transform: translate(-50%, -50%); border-radius: 4px; box-shadow: 0 0 0 2px rgba(239, 68, 68, 0.3) inset; }
.bounding-box::after { content: '92% MATCH'; position: absolute; top: -20px; left: -2px; background: #ef4444; color: white; font-size: 10px; font-weight: bold; padding: 2px 6px; border-radius: 2px 2px 0 0; }

.evidence-details { padding: 24px; background: white; display: flex; flex-direction: column; gap: 16px; }
.detail-group { display: flex; flex-direction: column; gap: 4px; border-bottom: 1px solid #f1f5f9; padding-bottom: 12px; }
.detail-group:last-child { border-bottom: none; }
.detail-group label { font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; color: #64748b; font-weight: 600; }
.detail-group .value { font-size: 15px; color: #0f172a; }

.action-area { display: flex; flex-direction: column; gap: 10px; margin-top: auto; }
.resolve-btn { background: #16a34a; color: white; border: none; padding: 12px; border-radius: 8px; font-size: 14px; font-weight: 600; cursor: pointer; transition: background 0.2s; }
.resolve-btn:hover { background: #15803d; }
.flag-btn { background: white; color: #dc2626; border: 1px solid #fca5a5; padding: 12px; border-radius: 8px; font-size: 14px; font-weight: 600; cursor: pointer; transition: all 0.2s; }
.flag-btn:hover { background: #fef2f2; border-color: #dc2626; }

.resolved-notice { background: #f0fdf4; color: #166534; padding: 12px; border-radius: 8px; border: 1px solid #bbf7d0; font-weight: 500; font-size: 14px; text-align: center; margin-top: auto; }
</style>
