import { useState } from 'react'
import * as api from './api.js'
import TopicForm from './components/TopicForm.jsx'
import Quiz from './components/Quiz.jsx'
import Result from './components/Result.jsx'
import History from './components/History.jsx'

export default function App() {
  const [view, setView] = useState({ name: 'home' })
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')

  // One place for loading and error handling
  async function run(call, name) {
    setBusy(true)
    setError('')
    try {
      setView({ name, data: await call() })
    } catch (e) {
      setError(e.message)
    } finally {
      setBusy(false)
    }
  }

  function goHome() {
    setError('')
    setView({ name: 'home' })
  }

  return (
    <main>
      <h1>AI Quiz Builder</h1>
      <nav>
        <button onClick={goHome} disabled={busy}>New quiz</button>{' '}
        <button onClick={() => run(api.getHistory, 'history')} disabled={busy}>Past attempts</button>
      </nav>

      {error && <p className="error" role="alert">{error}</p>}
      {busy && <p role="status">Working, please wait…</p>}

      {view.name === 'home' && (
        <TopicForm busy={busy} onSubmit={(topic) => run(() => api.createQuiz(topic), 'quiz')} />
      )}
      {view.name === 'quiz' && (
        <Quiz
          key={view.data.id}
          quiz={view.data}
          busy={busy}
          onSubmit={(answers) => run(() => api.submitQuiz(view.data.id, answers), 'result')}
        />
      )}
      {view.name === 'result' && <Result result={view.data} />}
      {view.name === 'history' && (
        <History
          attempts={view.data.attempts}
          onOpen={(id) => run(() => api.getAttempt(id), 'result')}
        />
      )}
    </main>
  )
}
