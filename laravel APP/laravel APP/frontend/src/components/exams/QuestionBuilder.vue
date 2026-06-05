<script setup>
import { reactive, ref, watch } from 'vue'

const questions = defineModel({ type: Array, default: () => [] })

const newQuestion = reactive({
  type: 'mcq',
  text: '',
  marks: 1,
  options: [
    { text: 'Option A', isCorrect: true },
    { text: 'Option B', isCorrect: false }
  ],
  answer: 'true', // for true_false default correct answer
})

const expandedIndex = ref(null)

// Watch type change to set reasonable default values
watch(() => newQuestion.type, (newType) => {
  if (newType === 'mcq') {
    newQuestion.options = [
      { text: 'Option A', isCorrect: true },
      { text: 'Option B', isCorrect: false }
    ]
  } else if (newType === 'true_false') {
    newQuestion.options = []
    newQuestion.answer = 'true'
  } else {
    newQuestion.options = []
    newQuestion.answer = ''
  }
})

function addOption() {
  newQuestion.options.push({ text: `Option ${String.fromCharCode(65 + newQuestion.options.length)}`, isCorrect: false })
}

function removeOption(idx) {
  if (newQuestion.options.length <= 2) {
    alert('An MCQ question must have at least 2 options!')
    return
  }
  const wasCorrect = newQuestion.options[idx].isCorrect
  newQuestion.options.splice(idx, 1)
  
  // If we removed the correct option, set the first one as correct
  if (wasCorrect && newQuestion.options.length > 0) {
    newQuestion.options[0].isCorrect = true
  }
}

function selectCorrectOption(idx) {
  newQuestion.options.forEach((opt, i) => {
    opt.isCorrect = i === idx
  })
}

function addQuestion() {
  if (!newQuestion.text.trim()) {
    alert('Please enter the question text!')
    return
  }

  // Validate MCQ options
  if (newQuestion.type === 'mcq') {
    const hasText = newQuestion.options.every(opt => opt.text.trim())
    if (!hasText) {
      alert('Please fill out all MCQ options!')
      return
    }
    const hasCorrect = newQuestion.options.some(opt => opt.isCorrect)
    if (!hasCorrect) {
      alert('Please select a correct option for the MCQ question!')
      return
    }
  }

  // Clone and add
  const qData = structuredClone(newQuestion)
  
  // Clean up options for non-MCQ/TF questions
  if (qData.type !== 'mcq' && qData.type !== 'true_false') {
    qData.options = []
  }

  questions.value.push(qData)

  // Reset fields
  newQuestion.text = ''
  newQuestion.marks = 1
  if (newQuestion.type === 'mcq') {
    newQuestion.options = [
      { text: 'Option A', isCorrect: true },
      { text: 'Option B', isCorrect: false }
    ]
  }
}

function removeQuestion(idx) {
  questions.value.splice(idx, 1)
  if (expandedIndex.value === idx) {
    expandedIndex.value = null
  }
}

function move(idx, dir) {
  const target = idx + dir
  if (target < 0 || target >= questions.value.length) return
  const [q] = questions.value.splice(idx, 1)
  questions.value.splice(target, 0, q)
  
  if (expandedIndex.value === idx) {
    expandedIndex.value = target
  } else if (expandedIndex.value === target) {
    expandedIndex.value = idx
  }
}

function toggleExpand(idx) {
  expandedIndex.value = expandedIndex.value === idx ? null : idx
}

function getBadgeStyle(type) {
  switch (type) {
    case 'mcq': return 'bg-indigo-100 text-indigo-700 border-indigo-200'
    case 'true_false': return 'bg-teal-100 text-teal-700 border-teal-200'
    case 'short_text': return 'bg-amber-100 text-amber-700 border-amber-200'
    case 'essay': return 'bg-orange-100 text-orange-700 border-orange-200'
    case 'file_upload': return 'bg-rose-100 text-rose-700 border-rose-200'
    default: return 'bg-gray-100 text-gray-700 border-gray-200'
  }
}

function getBadgeLabel(type) {
  switch (type) {
    case 'mcq': return 'MCQ'
    case 'true_false': return 'True/False'
    case 'short_text': return 'Short Text'
    case 'essay': return 'Essay'
    case 'file_upload': return 'File Upload'
    default: return type
  }
}
</script>

<template>
  <section class="qb-panel">
    <div class="panel-header">
      <div class="title-wrap">
        <span class="icon">✏️</span>
        <h3>Interactive Question Builder</h3>
      </div>
      <span class="count-badge" v-if="questions.length > 0">
        {{ questions.length }} {{ questions.length === 1 ? 'Question' : 'Questions' }} Added
      </span>
    </div>

    <!-- Question Creator -->
    <div class="creator-box">
      <div class="input-grid">
        <div class="form-group">
          <label>Question Type</label>
          <select v-model="newQuestion.type" class="qb-select">
            <option value="mcq">Multiple Choice (MCQ)</option>
            <option value="true_false">True / False</option>
            <option value="short_text">Short Answer</option>
            <option value="essay">Essay Question</option>
            <option value="file_upload">File Upload Upload Answer</option>
          </select>
        </div>

        <div class="form-group flex-2">
          <label>Question Text</label>
          <input v-model="newQuestion.text" class="qb-input" placeholder="Type the question here..." required />
        </div>

        <div class="form-group">
          <label>Marks</label>
          <input v-model.number="newQuestion.marks" type="number" min="1" class="qb-input text-center" placeholder="1" />
        </div>
      </div>

      <!-- Dynamic Question Type Subforms -->
      <!-- MCQ Subform -->
      <div v-if="newQuestion.type === 'mcq'" class="subform-box animate-fade">
        <div class="subform-header">
          <h4>Configure MCQ Options</h4>
          <button type="button" @click="addOption" class="add-opt-btn">+ Add Option</button>
        </div>
        
        <div class="options-list">
          <div v-for="(opt, idx) in newQuestion.options" :key="idx" class="option-row">
            <label class="correct-radio-label">
              <input 
                type="radio" 
                name="mcq_correct" 
                :checked="opt.isCorrect" 
                @change="selectCorrectOption(idx)" 
                class="radio-input"
              />
              <span class="radio-indicator" :class="{'selected': opt.isCorrect}"></span>
            </label>
            <input 
              v-model="opt.text" 
              class="qb-input opt-input" 
              :placeholder="`Option ${idx + 1}`" 
              :class="{'correct-border': opt.isCorrect}"
            />
            <button type="button" @click="removeOption(idx)" class="remove-opt-btn" title="Remove option">✖</button>
          </div>
        </div>
        <p class="helper-text">Select the radio button next to the correct option.</p>
      </div>

      <!-- True/False Subform -->
      <div v-if="newQuestion.type === 'true_false'" class="subform-box animate-fade">
        <h4>Configure Correct Choice</h4>
        <div class="tf-choices">
          <button 
            type="button" 
            class="tf-btn" 
            :class="{'selected true-btn': newQuestion.answer === 'true'}"
            @click="newQuestion.answer = 'true'"
          >
            True (صح)
          </button>
          <button 
            type="button" 
            class="tf-btn" 
            :class="{'selected false-btn': newQuestion.answer === 'false'}"
            @click="newQuestion.answer = 'false'"
          >
            False (خطأ)
          </button>
        </div>
      </div>

      <!-- Footer Button -->
      <div class="creator-footer">
        <button type="button" class="qb-add-btn" @click="addQuestion">
          ➕ Append Question to Exam
        </button>
      </div>
    </div>

    <!-- Questions List Display -->
    <div class="questions-list-section">
      <h4 class="list-title">Exam Questions Structure</h4>
      
      <div class="list-container">
        <div v-for="(q, idx) in questions" :key="idx" class="q-item" :class="{'expanded': expandedIndex === idx}">
          <div class="q-item-header" @click="toggleExpand(idx)">
            <div class="q-header-left">
              <span class="q-num">{{ idx + 1 }}</span>
              <span class="q-badge" :class="getBadgeStyle(q.type)">{{ getBadgeLabel(q.type) }}</span>
              <p class="q-title-text">{{ q.text || 'Untitled Question' }}</p>
            </div>
            
            <div class="q-header-right">
              <span class="q-marks">{{ q.marks }} {{ q.marks === 1 ? 'Mark' : 'Marks' }}</span>
              <div class="q-controls" @click.stop>
                <button type="button" class="ctrl-btn" @click="move(idx, -1)" :disabled="idx === 0" title="Move Up">↑</button>
                <button type="button" class="ctrl-btn" @click="move(idx, 1)" :disabled="idx === questions.length - 1" title="Move Down">↓</button>
                <button type="button" class="ctrl-btn delete-btn" @click="removeQuestion(idx)" title="Delete Question">✖</button>
              </div>
            </div>
          </div>

          <!-- Expanded details for options overview -->
          <div class="q-details animate-expand" v-if="expandedIndex === idx">
            <!-- MCQ Details -->
            <div v-if="q.type === 'mcq'" class="details-section">
              <h5>Options Breakdown</h5>
              <div class="details-options">
                <div v-for="(opt, oIdx) in q.options" :key="oIdx" class="details-opt-item" :class="{'correct': opt.isCorrect}">
                  <span class="opt-bullet" :class="{'correct': opt.isCorrect}">{{ opt.isCorrect ? '✓' : '•' }}</span>
                  <span class="opt-text">{{ opt.text }}</span>
                  <span class="opt-tag" v-if="opt.isCorrect">Correct Answer</span>
                </div>
              </div>
            </div>

            <!-- True/False Details -->
            <div v-if="q.type === 'true_false'" class="details-section">
              <h5>Correct Answer</h5>
              <div class="tf-answer-badge" :class="q.answer === 'true' ? 'correct-true' : 'correct-false'">
                {{ q.answer === 'true' ? 'True (صح)' : 'False (خطأ)' }}
              </div>
            </div>

            <!-- Other Types Details -->
            <div v-if="q.type !== 'mcq' && q.type !== 'true_false'" class="details-section">
              <span class="instruction-placeholder">📥 Students will submit their answer directly via this input type.</span>
            </div>
          </div>
        </div>

        <div v-if="questions.length === 0" class="empty-list">
          <span class="empty-icon">📝</span>
          <p class="empty-title">No questions added yet</p>
          <p class="empty-desc">Fill out the creator form above and click "Append Question to Exam" to start building your questions list.</p>
        </div>
      </div>
    </div>
  </section>
</template>

<style scoped>
.qb-panel {
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  background: #ffffff;
  padding: 24px;
  display: grid;
  gap: 24px;
  box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
}

.panel-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  border-bottom: 2px solid #f1f5f9;
  padding-bottom: 12px;
}

.title-wrap {
  display: flex;
  align-items: center;
  gap: 10px;
}

.title-wrap .icon {
  font-size: 20px;
}

.panel-header h3 {
  margin: 0;
  font-size: 18px;
  font-weight: 700;
  color: #0f172a;
}

.count-badge {
  background: #e0f2fe;
  color: #0369a1;
  font-size: 12px;
  font-weight: 700;
  padding: 6px 12px;
  border-radius: 20px;
}

/* Creator Box Styles */
.creator-box {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  padding: 20px;
  display: grid;
  gap: 16px;
}

.input-grid {
  display: flex;
  gap: 16px;
  flex-wrap: wrap;
}

.form-group {
  display: flex;
  flex-direction: column;
  gap: 6px;
  flex: 1;
  min-width: 150px;
}

.form-group.flex-2 {
  flex: 3;
  min-width: 280px;
}

.form-group label {
  font-size: 12px;
  font-weight: 600;
  color: #475569;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.qb-select, .qb-input {
  height: 38px;
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  padding: 0 12px;
  font-size: 13px;
  background: #ffffff;
  color: #0f172a;
  transition: all 0.2s ease;
  width: 100%;
}

.qb-select:focus, .qb-input:focus {
  border-color: #3b82f6;
  outline: none;
  box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.15);
}

.text-center {
  text-align: center;
}

/* MCQ Subform Styles */
.subform-box {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  padding: 16px;
  display: grid;
  gap: 12px;
}

.subform-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.subform-header h4 {
  margin: 0;
  font-size: 14px;
  font-weight: 600;
  color: #334155;
}

.add-opt-btn {
  background: #e2e8f0;
  border: none;
  border-radius: 6px;
  color: #475569;
  padding: 6px 12px;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s;
}

.add-opt-btn:hover {
  background: #cbd5e1;
  color: #1e293b;
}

.options-list {
  display: grid;
  gap: 8px;
}

.option-row {
  display: flex;
  align-items: center;
  gap: 12px;
}

.correct-radio-label {
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
}

.radio-input {
  display: none;
}

.radio-indicator {
  width: 18px;
  height: 18px;
  border: 2px solid #cbd5e1;
  border-radius: 50%;
  position: relative;
  transition: all 0.2s;
}

.radio-indicator.selected {
  border-color: #16a34a;
  background: #16a34a;
}

.radio-indicator.selected::after {
  content: '';
  position: absolute;
  width: 6px;
  height: 6px;
  background: white;
  border-radius: 50%;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
}

.opt-input {
  flex-grow: 1;
}

.correct-border {
  border-color: #86efac !important;
}

.remove-opt-btn {
  background: transparent;
  border: none;
  color: #94a3b8;
  font-size: 14px;
  cursor: pointer;
  padding: 6px;
  transition: color 0.2s;
}

.remove-opt-btn:hover {
  color: #ef4444;
}

.helper-text {
  margin: 0;
  font-size: 11px;
  color: #64748b;
  font-style: italic;
}

/* True / False Styles */
.tf-choices {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
  margin-top: 8px;
}

.tf-btn {
  height: 42px;
  border: 1px solid #cbd5e1;
  background: #ffffff;
  border-radius: 6px;
  font-size: 14px;
  font-weight: 600;
  color: #475569;
  cursor: pointer;
  transition: all 0.2s;
}

.tf-btn:hover {
  background: #f1f5f9;
}

.tf-btn.selected.true-btn {
  background: #dcfce7;
  border-color: #16a34a;
  color: #15803d;
}

.tf-btn.selected.false-btn {
  background: #fee2e2;
  border-color: #ef4444;
  color: #b91c1c;
}

/* Creator Footer */
.creator-footer {
  display: flex;
  justify-content: flex-end;
  border-top: 1px solid #e2e8f0;
  padding-top: 14px;
}

.qb-add-btn {
  background: #1e3a8a;
  border: none;
  color: white;
  border-radius: 6px;
  padding: 10px 18px;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s;
}

.qb-add-btn:hover {
  background: #1e40af;
  box-shadow: 0 4px 6px -1px rgba(30, 58, 138, 0.2);
}

/* Questions List Section */
.questions-list-section {
  display: grid;
  gap: 12px;
}

.list-title {
  margin: 0;
  font-size: 15px;
  font-weight: 700;
  color: #334155;
  border-left: 3px solid #1e3a8a;
  padding-left: 8px;
}

.list-container {
  display: grid;
  gap: 10px;
}

.q-item {
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  overflow: hidden;
  transition: all 0.2s;
  background: #ffffff;
}

.q-item:hover {
  border-color: #cbd5e1;
}

.q-item.expanded {
  box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
  border-color: #93c5fd;
}

.q-item-header {
  padding: 14px 18px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  cursor: pointer;
  user-select: none;
}

.q-header-left {
  display: flex;
  align-items: center;
  gap: 12px;
  flex: 1;
  min-width: 0;
}

.q-num {
  font-weight: bold;
  font-size: 14px;
  color: #64748b;
  min-width: 18px;
}

.q-badge {
  padding: 3px 8px;
  border-radius: 4px;
  font-size: 10px;
  font-weight: bold;
  letter-spacing: 0.5px;
  border: 1px solid;
  white-space: nowrap;
}

.q-title-text {
  margin: 0;
  font-size: 13px;
  font-weight: 600;
  color: #0f172a;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  padding-right: 15px;
}

.q-header-right {
  display: flex;
  align-items: center;
  gap: 16px;
}

.q-marks {
  font-size: 12px;
  font-weight: 600;
  color: #475569;
  white-space: nowrap;
}

.q-controls {
  display: flex;
  gap: 4px;
}

.ctrl-btn {
  background: #f1f5f9;
  border: 1px solid #cbd5e1;
  border-radius: 4px;
  width: 24px;
  height: 24px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 11px;
  cursor: pointer;
  color: #475569;
  transition: all 0.2s;
}

.ctrl-btn:hover:not(:disabled) {
  background: #e2e8f0;
  color: #0f172a;
}

.ctrl-btn:disabled {
  opacity: 0.4;
  cursor: not-allowed;
}

.ctrl-btn.delete-btn {
  background: #fee2e2;
  border-color: #fca5a5;
  color: #b91c1c;
}

.ctrl-btn.delete-btn:hover {
  background: #fca5a5;
  color: #7f1d1d;
}

/* Expanded Details */
.q-details {
  border-top: 1px dashed #e2e8f0;
  padding: 16px 18px;
  background: #f8fafc;
}

.details-section h5 {
  margin: 0 0 10px 0;
  font-size: 11px;
  text-transform: uppercase;
  color: #64748b;
  letter-spacing: 0.5px;
}

.details-options {
  display: grid;
  gap: 8px;
}

.details-opt-item {
  display: flex;
  align-items: center;
  gap: 10px;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 6px;
  padding: 8px 12px;
  font-size: 12px;
  color: #475569;
}

.details-opt-item.correct {
  border-color: #86efac;
  background: #f0fdf4;
  color: #166534;
}

.opt-bullet {
  font-weight: bold;
  font-size: 14px;
}

.opt-bullet.correct {
  color: #16a34a;
}

.opt-tag {
  margin-left: auto;
  font-size: 9px;
  font-weight: 700;
  text-transform: uppercase;
  background: #dcfce7;
  color: #16a34a;
  padding: 2px 6px;
  border-radius: 4px;
}

.tf-answer-badge {
  display: inline-block;
  font-size: 12px;
  font-weight: 700;
  padding: 6px 16px;
  border-radius: 6px;
  text-align: center;
  border: 1px solid;
}

.tf-answer-badge.correct-true {
  background: #dcfce7;
  color: #15803d;
  border-color: #86efac;
}

.tf-answer-badge.correct-false {
  background: #fee2e2;
  color: #b91c1c;
  border-color: #fca5a5;
}

.instruction-placeholder {
  font-size: 12px;
  color: #64748b;
  font-style: italic;
}

/* Empty State */
.empty-list {
  padding: 40px 20px;
  text-align: center;
  background: #f8fafc;
  border: 2px dashed #cbd5e1;
  border-radius: 10px;
  color: #64748b;
}

.empty-icon {
  font-size: 32px;
  display: block;
  margin-bottom: 12px;
}

.empty-title {
  font-weight: 700;
  font-size: 14px;
  margin: 0 0 4px 0;
  color: #334155;
}

.empty-desc {
  font-size: 12px;
  margin: 0;
  max-width: 320px;
  margin-left: auto;
  margin-right: auto;
  line-height: 1.5;
}

/* Animations */
.animate-fade {
  animation: fadeIn 0.2s ease-out;
}

.animate-expand {
  animation: slideDown 0.2s ease-out;
}

@keyframes fadeIn {
  from { opacity: 0; transform: translateY(-5px); }
  to { opacity: 1; transform: translateY(0); }
}

@keyframes slideDown {
  from { height: 0; opacity: 0; overflow: hidden; }
  to { height: auto; opacity: 1; }
}
</style>
