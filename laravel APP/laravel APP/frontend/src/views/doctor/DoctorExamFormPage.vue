<script setup>
import { reactive, ref, computed } from 'vue'
import { useRouter } from 'vue-router'
import { useDoctorStore } from '../../stores/doctor'
import QuestionBuilder from '../../components/exams/QuestionBuilder.vue'

const router = useRouter()
const store = useDoctorStore()
const saving = ref(false)
const questions = ref([])
const uploadProgress = ref(0)
const selectedFile = ref(null)
const fileInput = ref(null)
const isDragging = ref(false)
const courses = ref([])
const showAddCourse = ref(false)
const newCourse = reactive({ code: '', name: '' })

import api from '../../lib/api'
import { onMounted } from 'vue'

onMounted(async () => {
  try {
    const { data } = await api.get('/courses')
    courses.value = data.data || []
    if (courses.value.length > 0 && form.course_id === 1) {
      form.course_id = courses.value[0].id
    }
  } catch (e) {
    console.error('Failed to load courses')
  }
})

async function addNewCourse() {
  if (!newCourse.code || !newCourse.name) return alert('Please enter both code and name')
  try {
    const { data } = await api.post('/courses', newCourse)
    courses.value.push(data.data)
    form.course_id = data.data.id
    showAddCourse.value = false
    newCourse.code = ''
    newCourse.name = ''
  } catch (e) {
    alert('Failed to add course. Make sure code is unique.')
  }
}

const form = reactive({
  title: '',
  description: '',
  course_id: 1,
  subject: '',
  duration_minutes: 60,
  start_time: '',
  end_time: '',
  total_marks: 100,
  instructions: '',
  is_published: false,
  auto_grading: true,
  randomize_questions: true,
})

function handleTimeChange() {
  if (form.start_time) {
    const start = new Date(form.start_time)
    const end = form.end_time ? new Date(form.end_time) : null
    
    if (!end || isNaN(end.getTime()) || end <= start) {
      const autoEnd = new Date(start.getTime() + (form.duration_minutes || 60) * 60000)
      const offset = autoEnd.getTimezoneOffset() * 60000
      form.end_time = new Date(autoEnd.getTime() - offset).toISOString().slice(0, 16)
    }
  }
}

const fileIcon = computed(() => {
  if (!selectedFile.value) return ''
  const type = selectedFile.value.type
  if (type.includes('pdf')) return '📄 PDF'
  if (type.includes('word') || type.includes('document')) return '📝 Word'
  if (type.includes('image')) return '🖼️ Image'
  return '📎 File'
})

const formattedFileSize = computed(() => {
  if (!selectedFile.value) return ''
  const size = selectedFile.value.size / 1024 / 1024
  return size.toFixed(2) + ' MB'
})

function handleFileSelect(event) {
  const file = event.target.files[0]
  if (file) validateAndSetFile(file)
}

function handleDrop(event) {
  isDragging.value = false
  const file = event.dataTransfer.files[0]
  if (file) validateAndSetFile(file)
}

function validateAndSetFile(file) {
  const allowedTypes = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'image/png', 'image/jpeg', 'image/jpg']
  if (!allowedTypes.includes(file.type)) {
    alert('Invalid file type. Only PDF, DOC, DOCX, and Images are allowed.')
    return
  }
  if (file.size > 20 * 1024 * 1024) {
    alert('File size exceeds 20MB limit.')
    return
  }
  selectedFile.value = file
}

function removeFile() {
  selectedFile.value = null
  if (fileInput.value) fileInput.value.value = ''
}

async function submit() {
  handleTimeChange()
  saving.value = true
  uploadProgress.value = 0
  try {
    const formData = new FormData()
    Object.keys(form).forEach(key => {
      if (key === 'start_time' || key === 'end_time') {
        const dateVal = form[key]
        if (dateVal) {
          formData.append(key, new Date(dateVal).toISOString())
        }
      } else {
        formData.append(key, form[key])
      }
    })
    
    if (selectedFile.value) {
      formData.append('exam_file', selectedFile.value)
    }

    if (questions.value && questions.value.length > 0) {
      formData.append('questions', JSON.stringify(questions.value))
    }

    await store.createExam(formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
      onUploadProgress: (progressEvent) => {
        const percentCompleted = Math.round((progressEvent.loaded * 100) / progressEvent.total)
        uploadProgress.value = percentCompleted
      }
    })
    router.push('/doctor/exams')
  } catch (e) {
    alert('Failed to save exam: ' + (e.response?.data?.message || e.message))
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <div class="page">
    <h2>Create / Edit Exam</h2>
    <form class="layout" @submit.prevent="submit">
      <div class="left-col">
        <section class="panel mb-3">
          <input v-model="form.title" class="input" placeholder="Exam title" required />
          <textarea v-model="form.description" rows="4" class="input area" placeholder="Description (rich text can be integrated)" />
          <div class="grid2">
            <input v-model="form.subject" class="input" placeholder="Subject" />
            <div class="course-selector" style="display: flex; gap: 10px; flex-direction: column;">
              <div style="display: flex; gap: 10px;">
                <select v-model="form.course_id" class="input" style="flex: 1;">
                  <option v-for="c in courses" :key="c.id" :value="c.id">{{ c.code }} - {{ c.name }}</option>
                  <option v-if="courses.length === 0" value="" disabled>No courses available</option>
                </select>
                <button type="button" @click="showAddCourse = !showAddCourse" class="btn" style="white-space: nowrap; padding: 0 10px;">+ Add New</button>
              </div>
              <div v-if="showAddCourse" style="display: flex; gap: 10px; padding: 10px; background: #f1f5f9; border-radius: 6px;">
                <input v-model="newCourse.code" placeholder="Code (e.g. CS101)" class="input" style="flex: 1;" />
                <input v-model="newCourse.name" placeholder="Name (e.g. Intro to CS)" class="input" style="flex: 2;" />
                <button type="button" @click="addNewCourse" class="btn" style="background: #16a34a;">Save</button>
              </div>
            </div>
            <input v-model.number="form.duration_minutes" type="number" min="1" class="input" placeholder="Duration (minutes)" @change="handleTimeChange" />
            <input v-model.number="form.total_marks" type="number" min="1" class="input" placeholder="Total marks" />
            <input v-model="form.start_time" type="datetime-local" class="input" required @change="handleTimeChange" />
            <input v-model="form.end_time" type="datetime-local" class="input" required @change="handleTimeChange" />
          </div>
          <textarea v-model="form.instructions" rows="3" class="input area" placeholder="Instructions" />
        </section>

        <section class="panel">
          <h3 class="panel-title">Exam Attachment (Optional)</h3>
          
          <div 
            class="upload-area" 
            :class="{ 'dragging': isDragging }"
            @dragover.prevent="isDragging = true"
            @dragleave.prevent="isDragging = false"
            @drop.prevent="handleDrop"
            @click="fileInput.click()"
            v-if="!selectedFile"
          >
            <input type="file" ref="fileInput" class="hidden" @change="handleFileSelect" accept=".pdf,.doc,.docx,.png,.jpg,.jpeg" />
            <div class="upload-content">
              <span class="text-3xl mb-2">📥</span>
              <p class="font-medium text-gray-700">Click to upload or drag and drop</p>
              <p class="text-xs text-gray-500 mt-1">PDF, DOC, DOCX, JPG or PNG (MAX. 20MB)</p>
            </div>
          </div>

          <div v-else class="file-preview">
            <div class="file-info">
              <span class="file-icon">{{ fileIcon }}</span>
              <div class="file-details">
                <p class="file-name">{{ selectedFile.name }}</p>
                <p class="file-size">{{ formattedFileSize }}</p>
              </div>
            </div>
            <button type="button" class="remove-btn" @click="removeFile">✖</button>
          </div>
          
          <div v-if="saving && uploadProgress > 0" class="progress-bar mt-3">
            <div class="progress-fill" :style="{ width: uploadProgress + '%' }"></div>
            <span class="progress-text">{{ uploadProgress }}% Uploading...</span>
          </div>
        </section>
      </div>

      <section class="panel side">
        <label class="switch-row">
          <span>Publish now</span>
          <input v-model="form.is_published" type="checkbox" />
        </label>
        <label class="switch-row">
          <span>Enable auto grading</span>
          <input v-model="form.auto_grading" type="checkbox" />
        </label>
        <label class="switch-row">
          <span>Randomize questions</span>
          <input v-model="form.randomize_questions" type="checkbox" />
        </label>
        <button :disabled="saving" class="save-btn">{{ saving ? 'Saving...' : 'Save Exam' }}</button>
      </section>
    </form>

    <QuestionBuilder v-model="questions" />
  </div>
</template>

<style scoped>
.page { display: grid; gap: 10px; }
h2 { margin: 0; font-size: 22px; }
.layout { display: grid; grid-template-columns: 2fr 1fr; gap: 10px; align-items: start; }
.left-col { display: flex; flex-direction: column; gap: 10px; }
.mb-3 { margin-bottom: 0; }
.panel { border: 1px solid #e2e8f0; border-radius: 6px; background: #fff; padding: 12px; display: grid; gap: 10px; }
.panel-title { font-size: 14px; font-weight: 600; margin: 0 0 5px 0; color: #334155; }
.grid2 { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
.input { height: 34px; border: 1px solid #cbd5e1; border-radius: 6px; padding: 0 10px; font-size: 13px; }
.area { height: auto; padding: 8px 10px; }
.switch-row { display: flex; align-items: center; justify-content: space-between; font-size: 13px; }
.save-btn { height: 34px; border: none; border-radius: 6px; background: #1e3a8a; color: #fff; font-size: 13px; cursor: pointer; transition: all 0.2s; }
.save-btn:disabled { background: #94a3b8; cursor: not-allowed; }

/* Upload Styles */
.hidden { display: none; }
.upload-area { border: 2px dashed #cbd5e1; border-radius: 8px; padding: 20px; text-align: center; cursor: pointer; background: #f8fafc; transition: all 0.2s ease; }
.upload-area:hover, .upload-area.dragging { border-color: #3b82f6; background: #eff6ff; }
.upload-content { display: flex; flex-direction: column; align-items: center; }
.file-preview { display: flex; align-items: center; justify-content: space-between; padding: 10px; border: 1px solid #e2e8f0; border-radius: 6px; background: #f8fafc; }
.file-info { display: flex; align-items: center; gap: 12px; }
.file-icon { font-size: 24px; }
.file-details p { margin: 0; line-height: 1.4; }
.file-name { font-size: 13px; font-weight: 500; color: #0f172a; }
.file-size { font-size: 11px; color: #64748b; }
.remove-btn { background: none; border: none; color: #ef4444; cursor: pointer; font-size: 14px; padding: 4px; border-radius: 4px; transition: background 0.2s; }
.remove-btn:hover { background: #fee2e2; }

/* Progress Bar */
.progress-bar { height: 20px; background: #e2e8f0; border-radius: 10px; overflow: hidden; position: relative; }
.progress-fill { height: 100%; background: #22c55e; transition: width 0.3s ease; }
.progress-text { position: absolute; top: 0; left: 0; width: 100%; text-align: center; font-size: 11px; line-height: 20px; color: #000; font-weight: 500; text-shadow: 0 0 2px #fff; }

@media (max-width: 980px) { .layout { grid-template-columns: 1fr; } .grid2 { grid-template-columns: 1fr; } }
</style>
