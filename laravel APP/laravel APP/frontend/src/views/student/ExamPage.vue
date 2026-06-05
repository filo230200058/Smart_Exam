<script setup>
import { onBeforeUnmount, onMounted, onUnmounted, ref, computed, nextTick } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api from '../../lib/api'

const route = useRoute()
const router = useRouter()
const submission = ref(null)
const exam = ref(null)
const remaining = ref(0)
const uploadingAnswers = ref({})
const uploadingGeneric = ref(false)
const genericText = ref('')
const savingText = ref(false)
const autoSubmitting = ref(false)
let timer = null

const videoElement = ref(null)
let stream = null

onUnmounted(() => {
  stopCamera()
})

function stopCamera() {
  if (stream) {
    stream.getTracks().forEach(track => track.stop())
  }
}

async function initCamera() {
  try {
    stream = await navigator.mediaDevices.getUserMedia({ video: true })
    nextTick(() => {
      if (videoElement.value) {
        videoElement.value.srcObject = stream
      }
    })
  } catch (err) {
    console.error('Camera access denied or unavailable.', err)
    alert('Please allow camera access. The exam requires monitoring.')
  }
}

const waitingForAI = ref(false) // No longer blocking
let onnxSession = null
let inferenceTimer = null

async function startExam() {
  try {
    const { data } = await api.post(`/exams/${route.params.id}/start`)
    submission.value = data.submission
    exam.value = data.exam
    
    // Calculate remaining time dynamically from start timestamp
    const started = new Date(submission.value.started_at)
    const elapsed = Math.floor((new Date() - started) / 1000)
    remaining.value = Math.max((exam.value.duration_minutes * 60) - elapsed, 0)
    
    if (remaining.value <= 0) {
      autoSubmitting.value = true
      await submitExam(true)
      return
    }
    genericText.value = submission.value.generic_answer_text || ''
    
    // Initialize the camera
    await initCamera()
    
    // Load Model and Start Inference in Browser
    await loadModel()
    startInference()
    
    // Start the exam timer immediately
    startTimer()
    
    // Start polling for submission status (to detect if AI closed the exam)
    const statusTimer = setInterval(async () => {
      try {
        const res = await api.get(`/submissions/${submission.value.id}/status`)
        if (res.data.status === 'submitted') {
          clearInterval(statusTimer)
          if (timer) clearInterval(timer)
          if (inferenceTimer) clearInterval(inferenceTimer)
          
          autoSubmitting.value = true
          setTimeout(() => {
            alert('🚨 Your exam has been closed automatically due to excessive violations ( cheating detections)!')
            router.push('/student/courses')
          }, 2000)
        }
      } catch (err) {
        console.error('Failed to check submission status', err)
      }
    }, 5000)
    
  } catch (e) {
    if (e.response && e.response.status === 403) {
      alert(e.response.data.message || 'You cannot enter this exam.')
    } else {
      alert('Failed to start exam. It might not be available.')
    }
    router.push('/student/courses')
  }
}

function startTimer() {
  timer = setInterval(async () => {
    remaining.value -= 1
    if (remaining.value <= 0) {
      clearInterval(timer)
      autoSubmitting.value = true
      await submitExam(true)
    }
  }, 1000)
}

async function loadModel() {
  try {
    // Load ONNX model from public folder
    onnxSession = await ort.InferenceSession.create('/models/best.onnx')
    console.log('ONNX Model loaded successfully')
  } catch (e) {
    console.error('Failed to load ONNX model', e)
  }
}

function startInference() {
  if (!onnxSession) return

  inferenceTimer = setInterval(async () => {
    if (!videoElement.value) return

    try {
      // 1. Capture frame and resize to 224x224
      const canvas = document.createElement('canvas')
      canvas.width = 224
      canvas.height = 224
      const ctx = canvas.getContext('2d')
      ctx.drawImage(videoElement.value, 0, 0, 224, 224)
      
      const imageData = ctx.getImageData(0, 0, 224, 224)
      const { data } = imageData
      
      // 2. Preprocess (Planar RGB, Normalized)
      const r = []
      const g = []
      const b = []
      for (let i = 0; i < data.length; i += 4) {
        r.push(data[i] / 255.0)
        g.push(data[i + 1] / 255.0)
        b.push(data[i + 2] / 255.0)
      }
      const tensorData = new Float32Array([...r, ...g, ...b])
      const tensor = new ort.Tensor('float32', tensorData, [1, 3, 224, 224])

      // 3. Run Inference
      const output = await onnxSession.run({ images: tensor })
      const outputName = Object.keys(output)[0]
      const results = output[outputName].data
      
      // Class 0: cheating, Class 1: normal
      const cheatingScore = results[0]
      const normalScore = results[1]

      if (cheatingScore > normalScore) {
        console.log('🚨 Cheating detected by Browser AI!')
        
        // Send alert with screenshot
        canvas.toBlob(async (blob) => {
          const formData = new FormData()
          formData.append('student_id', submission.value.student_id)
          formData.append('exam_id', exam.value.id)
          formData.append('violation_type', 'Cheating detected by Browser AI')
          formData.append('confidence_score', Math.min(cheatingScore * 100, 100).toFixed(2))
          formData.append('screenshot', blob, 'screenshot.jpg')

          try {
            const res = await api.post('/ai/alerts', formData, {
              headers: { 'Content-Type': 'multipart/form-data' }
            })
            console.log('🌐 Alert sent to Laravel successfully!')
            
            // If alerts count reached 3, auto-submit and close!
            if (res.data.count >= 3) {
              if (timer) clearInterval(timer)
              if (inferenceTimer) clearInterval(inferenceTimer)
              
              autoSubmitting.value = true
              setTimeout(() => {
                alert('🚨 Your exam has been closed automatically due to excessive violations ( cheating detections)!')
                router.push('/student/courses')
              }, 2000)
            }
          } catch (err) {
            console.error('Failed to send alert', err)
          }
        }, 'image/jpeg')
      }

    } catch (err) {
      console.error('Inference error', err)
    }
  }, 2000) // Run every second
}

onBeforeUnmount(() => {
  if (inferenceTimer) clearInterval(inferenceTimer)
})

const savingTextAnswer = ref({})

async function handleAnswerUpload(event, questionId) {
  const file = event.target.files[0]
  if (!file) return

  const allowedTypes = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'image/png', 'image/jpeg', 'image/jpg']
  if (!allowedTypes.includes(file.type) || file.size > 20 * 1024 * 1024) {
    window.alert('Invalid file or size exceeds 20MB.')
    return
  }

  uploadingAnswers.value[questionId] = true
  const formData = new FormData()
  formData.append('question_id', questionId)
  formData.append('uploaded_file', file)

  try {
    const { data } = await api.post(`/submissions/${submission.value.id}/answers`, formData, {
      headers: { 'Content-Type': 'multipart/form-data' }
    })
    
    // Update local answers list
    const ansIdx = submission.value.answers.findIndex(a => a.question_id === questionId)
    if (ansIdx !== -1) {
      submission.value.answers[ansIdx] = data.answer
    } else {
      submission.value.answers.push(data.answer)
    }
  } catch (e) {
    window.alert('Failed to upload answer: ' + e.message)
  } finally {
    uploadingAnswers.value[questionId] = false
  }
}

async function saveOptionAnswer(questionId, optionId) {
  try {
    uploadingAnswers.value[questionId] = true
    const { data } = await api.post(`/submissions/${submission.value.id}/answers`, {
      question_id: questionId,
      selected_option_id: optionId
    })
    
    // Update local answers list
    const ansIdx = submission.value.answers.findIndex(a => a.question_id === questionId)
    if (ansIdx !== -1) {
      submission.value.answers[ansIdx] = data.answer
    } else {
      submission.value.answers.push(data.answer)
    }
  } catch (e) {
    window.alert('Failed to save answer: ' + (e.response?.data?.message || e.message))
  } finally {
    uploadingAnswers.value[questionId] = false
  }
}

async function saveTextAnswer(questionId, text) {
  if (text === undefined || text === null) return
  try {
    savingTextAnswer.value[questionId] = true
    const { data } = await api.post(`/submissions/${submission.value.id}/answers`, {
      question_id: questionId,
      answer_text: text
    })
    
    // Update local answers list
    const ansIdx = submission.value.answers.findIndex(a => a.question_id === questionId)
    if (ansIdx !== -1) {
      submission.value.answers[ansIdx] = data.answer
    } else {
      submission.value.answers.push(data.answer)
    }
  } catch (e) {
    console.error('Failed to save text answer', e)
  } finally {
    savingTextAnswer.value[questionId] = false
  }
}

async function saveGenericText() {
  if (!genericText.value) return
  savingText.value = true
  try {
    await api.post(`/submissions/${submission.value.id}/generic-file`, {
      generic_text: genericText.value
    })
  } catch (e) {
    console.error('Failed to save text')
  } finally {
    savingText.value = false
  }
}

async function handleGenericUpload(event) {
  const file = event.target.files[0]
  if (!file) return

  uploadingGeneric.value = true
  const formData = new FormData()
  formData.append('generic_file', file)

  try {
    await api.post(`/submissions/${submission.value.id}/generic-file`, formData, {
      headers: { 'Content-Type': 'multipart/form-data' }
    })
    alert('Answer file saved successfully!')
  } catch (e) {
    alert('Failed to upload answer file: ' + (e.response?.data?.message || e.message))
  } finally {
    uploadingGeneric.value = false
  }
}

async function submitExam(isAuto = false) {
  try {
    await api.post(`/submissions/${submission.value.id}/submit`)
    alert(isAuto ? 'Time is up! Your exam has been submitted automatically.' : 'Exam submitted successfully!')
    router.push('/student/courses')
  } catch (e) {
    if (!isAuto) alert('Failed to submit exam.')
  }
}

const formatTime = computed(() => {
  const h = Math.floor(remaining.value / 3600)
  const m = Math.floor((remaining.value % 3600) / 60)
  const s = remaining.value % 60
  return `${h > 0 ? h + ':' : ''}${m.toString().padStart(2, '0')}:${s.toString().padStart(2, '0')}`
})

onMounted(startExam)
onBeforeUnmount(() => timer && clearInterval(timer))
</script>

<template>
  <div class="page-container" v-if="exam">
    <div v-if="autoSubmitting" class="auto-submit-overlay">
      <div class="auto-submit-modal">
        <h2>⏳ Time's up!</h2>
        <p>Your exam is being submitted automatically...</p>
      </div>
    </div>



    <header class="exam-header">
      <div>
        <h1 class="exam-title">{{ exam.title }}</h1>
        <p class="exam-meta">{{ exam.course?.code || exam.subject }} - {{ exam.course?.name || '' }}</p>
      </div>
      <div class="timer" :class="{ 'text-red-600': remaining < 300 }">
        ⏳ {{ formatTime }}
      </div>
    </header>

    <div class="content-grid">
      <!-- Left Column: Attachments -->
      <div class="attachments-col">
        <h2 class="section-title">Exam Materials</h2>
        <div v-if="exam.attachments && exam.attachments.length" class="attachments-list">
          <div v-for="att in exam.attachments" :key="att.id" class="attachment-item">
            <div class="att-header">
              <span class="att-name">📄 {{ att.file_name }}</span>
            </div>
            
            <object 
              v-if="att.file_type === 'application/pdf'" 
              :data="`http://localhost:8000/api/attachments/${att.id}/view#toolbar=0&navpanes=0&scrollbar=0`" 
              type="application/pdf"
              class="pdf-viewer"
              title="Exam PDF"
            >
              <embed 
                :src="`http://localhost:8000/api/attachments/${att.id}/view#toolbar=0&navpanes=0&scrollbar=0`" 
                type="application/pdf" 
                class="pdf-viewer" 
              />
            </object>
            <div v-if="att.file_type === 'application/pdf'" class="text-center mt-2 mb-4">
              <a :href="`http://localhost:8000/api/attachments/${att.id}/view`" target="_blank" class="text-sm text-blue-600 hover:underline">If the PDF doesn't load, click here to open it in a new tab</a>
            </div>
            
            <img 
              v-else-if="att.file_type.startsWith('image/')"
              :src="`http://localhost:8000/api/attachments/${att.id}/view`"
              class="img-viewer"
              alt="Exam Image"
            />
            
            <a v-else :href="`http://localhost:8000/api/attachments/${att.id}/view`" target="_blank" class="download-btn mt-2 inline-block">
              Download File
            </a>
          </div>
        </div>
        <div v-else class="empty-state">
          No attachments provided by the instructor.
        </div>
        
        <div v-if="exam.instructions" class="instructions-box mt-4">
          <h3 class="font-bold mb-1">Instructions</h3>
          <p>{{ exam.instructions }}</p>
        </div>
      </div>

      <!-- Right Column: Questions / Answers -->
      <div class="questions-col">
        <h2 class="section-title">Submit Answers</h2>
        
        <div v-if="exam.questions && exam.questions.length" class="questions-list">
          <div v-for="(q, idx) in exam.questions" :key="q.id" class="question-card">
            <div class="q-header" style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 8px;">
              <p class="q-text"><strong>Q{{ idx + 1 }}:</strong> {{ q.question_text }}</p>
              <span class="q-marks-badge" style="background: #f1f5f9; color: #475569; font-size: 11px; font-weight: 600; padding: 2px 8px; border-radius: 4px; white-space: nowrap; margin-left: 10px;">
                {{ q.marks }} {{ q.marks === 1 ? 'Mark' : 'Marks' }}
              </span>
            </div>
            
            <div class="q-answer-area mt-3">
              <!-- MCQ Question Type -->
              <div v-if="q.type === 'mcq'" class="mcq-options-container" style="display: grid; gap: 8px;">
                <div v-for="opt in q.options" :key="opt.id" class="mcq-opt-row" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 8px 12px; transition: background 0.2s;">
                  <label class="mcq-opt-label" style="display: flex; align-items: center; gap: 10px; cursor: pointer; width: 100%;">
                    <input 
                      type="radio" 
                      :name="`mcq_${q.id}`" 
                      :checked="submission.answers.find(a => a.question_id === q.id)?.selected_option_id === opt.id"
                      @change="saveOptionAnswer(q.id, opt.id)"
                      class="mcq-radio-input"
                      style="accent-color: #1e3a8a; width: 16px; height: 16px;"
                    />
                    <span class="mcq-opt-text" style="font-size: 13px; color: #334155;">{{ opt.option_text }}</span>
                  </label>
                </div>
              </div>

              <!-- True / False Question Type -->
              <div v-else-if="q.type === 'true_false'" class="tf-options-container" style="display: flex; gap: 12px;">
                <div v-for="opt in q.options" :key="opt.id" class="tf-opt-row" style="flex: 1;">
                  <button 
                    type="button" 
                    class="tf-option-btn" 
                    :style="{
                      width: '100%',
                      padding: '10px',
                      borderRadius: '6px',
                      border: '1px solid #cbd5e1',
                      fontSize: '13px',
                      fontWeight: '600',
                      cursor: 'pointer',
                      transition: 'all 0.2s',
                      background: submission.answers.find(a => a.question_id === q.id)?.selected_option_id === opt.id
                        ? (opt.option_text.toLowerCase() === 'true' ? '#dcfce7' : '#fee2e2')
                        : '#ffffff',
                      borderColor: submission.answers.find(a => a.question_id === q.id)?.selected_option_id === opt.id
                        ? (opt.option_text.toLowerCase() === 'true' ? '#16a34a' : '#ef4444')
                        : '#cbd5e1',
                      color: submission.answers.find(a => a.question_id === q.id)?.selected_option_id === opt.id
                        ? (opt.option_text.toLowerCase() === 'true' ? '#15803d' : '#b91c1c')
                        : '#475569'
                    }"
                    @click="saveOptionAnswer(q.id, opt.id)"
                  >
                    {{ opt.option_text }}
                  </button>
                </div>
              </div>

              <!-- Short Text Question Type -->
              <div v-else-if="q.type === 'short_text'" class="short-text-container">
                <input 
                  type="text" 
                  :value="submission.answers.find(a => a.question_id === q.id)?.answer_text || ''"
                  @blur="e => saveTextAnswer(q.id, e.target.value)"
                  class="short-text-input" 
                  placeholder="Type your short answer here..."
                  style="width: 100%; height: 38px; border: 1px solid #cbd5e1; border-radius: 6px; padding: 0 12px; font-size: 13px;"
                />
                <p v-if="savingTextAnswer[q.id]" class="saving-text" style="color: #2563eb; font-size: 11px; margin-top: 4px;">Saving answer...</p>
              </div>

              <!-- Essay Question Type -->
              <div v-else-if="q.type === 'essay'" class="essay-container">
                <textarea 
                  rows="5"
                  :value="submission.answers.find(a => a.question_id === q.id)?.answer_text || ''"
                  @blur="e => saveTextAnswer(q.id, e.target.value)"
                  class="essay-textarea" 
                  placeholder="Write your detailed essay answer here..."
                  style="width: 100%; border: 1px solid #cbd5e1; border-radius: 6px; padding: 8px 12px; font-size: 13px; resize: vertical;"
                ></textarea>
                <p v-if="savingTextAnswer[q.id]" class="saving-text" style="color: #2563eb; font-size: 11px; margin-top: 4px;">Saving answer...</p>
              </div>

              <!-- File Upload Question Type -->
              <div v-else-if="q.type === 'file_upload'" class="file-upload-q">
                <div class="file-upload-row" style="display: flex; align-items: center; gap: 12px;">
                  <input type="file" @change="e => handleAnswerUpload(e, q.id)" class="file-input" />
                  <p v-if="uploadingAnswers[q.id]" class="uploading-text" style="color: #2563eb; font-size: 11px; font-weight: bold; margin: 0;">Uploading...</p>
                </div>
                
                <!-- If file already uploaded, show it -->
                <div v-if="submission.answers.find(a => a.question_id === q.id)?.uploaded_file" class="uploaded-file-notice" style="display: flex; align-items: center; gap: 6px; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 6px; padding: 6px 12px; margin-top: 8px;">
                  <span class="icon">✅</span>
                  <span class="file-name" style="font-size: 12px; font-weight: 600; color: #166534;">Answer Uploaded:</span>
                  <a 
                    :href="`http://localhost:8000/storage/${submission.answers.find(a => a.question_id === q.id).uploaded_file}`" 
                    target="_blank" 
                    class="view-file-link"
                    style="font-size: 12px; font-weight: 700; color: #2563eb; text-decoration: underline;"
                  >
                    View File
                  </a>
                </div>
              </div>
            </div>
          </div>
        </div>
        
        <!-- Generic Answer Area for File-Only Exams -->
        <div v-else class="generic-upload-area">
          <div class="generic-box" style="text-align: left;">
            <h3>Write Your Answer Here</h3>
            <p>Type your answer in the box below, or upload a file if needed.</p>
            
            <textarea 
              v-model="genericText" 
              rows="12" 
              class="input area w-full" 
              placeholder="Type your answer here..."
              @blur="saveGenericText"
            ></textarea>
            <p v-if="savingText" class="uploading-text mt-1">Saving text...</p>
            
            <hr style="margin: 20px 0; border: 0; border-top: 1px solid #e2e8f0;" />
            
            <h4 style="margin: 0 0 10px; font-size: 15px; color: #475569;">Optional: Upload File (Image/Word/PDF)</h4>
            <input type="file" @change="handleGenericUpload" class="file-input" accept=".pdf,.doc,.docx,.png,.jpg,.jpeg,.zip" />
            <p v-if="uploadingGeneric" class="uploading-text mt-2">Uploading your answer file...</p>
            <p v-if="submission.generic_file_path" class="success-text mt-2">✅ Answer file uploaded successfully.</p>
          </div>
        </div>

        <button @click="submitExam(false)" class="submit-exam-btn mt-6">Finish & Submit Exam</button>
      </div>
    </div>

    <!-- Floating Camera Feed -->
    <div class="camera-monitor">
      <video ref="videoElement" autoplay playsinline muted></video>
      <div class="recording-badge">🔴 Recording</div>
    </div>
  </div>
  <div v-else class="loading-state">
    Loading exam session...
  </div>
</template>

<style scoped>
.page-container { padding: 20px; max-width: 1400px; margin: 0 auto; min-height: 100vh; background: #f8fafc; position: relative; }
.exam-header { display: flex; justify-content: space-between; align-items: center; background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); margin-bottom: 20px; }
.exam-title { font-size: 24px; font-weight: 700; color: #1e293b; margin: 0; }
.exam-meta { color: #64748b; margin: 5px 0 0 0; }
.timer { font-size: 28px; font-weight: 700; color: #1e3a8a; }

.content-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; align-items: start; }
.section-title { font-size: 18px; font-weight: 600; color: #334155; margin-bottom: 15px; border-bottom: 2px solid #e2e8f0; padding-bottom: 8px; }

.attachments-col, .questions-col { background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }

.attachment-item { border: 1px solid #e2e8f0; border-radius: 6px; padding: 10px; margin-bottom: 15px; background: #f1f5f9; }
.att-header { font-weight: 600; color: #0f172a; margin-bottom: 10px; }
.pdf-viewer { width: 100%; height: 75vh; border: 1px solid #cbd5e1; border-radius: 4px; }
.img-viewer { max-width: 100%; height: auto; border: 1px solid #cbd5e1; border-radius: 4px; margin-bottom: 10px; }

.download-btn { background: #2563eb; color: #fff; text-decoration: none; padding: 8px 16px; border-radius: 6px; font-size: 14px; font-weight: 500; transition: background 0.2s; }
.download-btn:hover { background: #1d4ed8; }

.question-card { border: 1px solid #e2e8f0; padding: 15px; border-radius: 6px; margin-bottom: 15px; }
.q-text { margin: 0; font-size: 15px; color: #1e293b; }

.generic-box { background: #f8fafc; border: 2px dashed #cbd5e1; padding: 25px; border-radius: 8px; text-align: center; }
.generic-box h3 { margin: 0 0 8px; font-size: 18px; color: #334155; }
.generic-box p { margin: 0 0 16px; font-size: 14px; color: #64748b; }
.file-input { display: block; width: 100%; text-align: center; font-size: 14px; }

.uploading-text { color: #2563eb; font-weight: 600; font-size: 13px; }
.success-text { color: #16a34a; font-weight: 600; font-size: 13px; }

.empty-state { text-align: center; padding: 30px; color: #94a3b8; border: 2px dashed #e2e8f0; border-radius: 6px; }
.instructions-box { background: #fefce8; border-left: 4px solid #eab308; padding: 15px; color: #854d0e; }

.submit-exam-btn { width: 100%; background: #16a34a; color: white; border: none; padding: 14px; border-radius: 6px; font-size: 16px; font-weight: 600; cursor: pointer; transition: background 0.2s; }
.submit-exam-btn:hover { background: #15803d; }

.loading-state { display: flex; justify-content: center; align-items: center; min-height: 50vh; font-size: 20px; color: #64748b; }

/* Auto Submit Overlay */
.auto-submit-overlay { position: fixed; inset: 0; background: rgba(15, 23, 42, 0.9); z-index: 9999; display: flex; flex-direction: column; align-items: center; justify-content: center; color: white; }
.spinner { width: 40px; height: 40px; border: 4px solid rgba(255,255,255,0.3); border-top-color: #fff; border-radius: 50%; animation: spin 1s infinite linear; margin-bottom: 20px; }

/* Camera Monitor Styles */
.camera-monitor { position: fixed; bottom: 20px; right: 20px; width: 220px; height: 160px; background: #000; border-radius: 8px; border: 2px solid #334155; overflow: hidden; box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.3); z-index: 50; }
.camera-monitor video { width: 100%; height: 100%; object-fit: cover; transform: scaleX(-1); /* Mirror effect */ }
.recording-badge { position: absolute; top: 8px; left: 8px; background: rgba(0, 0, 0, 0.6); color: #ef4444; font-size: 11px; font-weight: bold; padding: 3px 8px; border-radius: 4px; animation: blink 2s infinite; }

@keyframes spin { to { transform: rotate(360deg); } }
@keyframes blink { 0%, 100% { opacity: 1; } 50% { opacity: 0.3; } }

@media (max-width: 980px) { .content-grid { grid-template-columns: 1fr; } .pdf-viewer { height: 50vh; } }
</style>
