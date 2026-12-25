// All HTTP calls live here, so components never deal with fetch
async function request(path, body) {
  const options = body
    ? { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) }
    : {}
  const response = await fetch(`/api${path}`, options)
  const data = await response.json().catch(() => null)
  if (!response.ok || !data) {
    throw new Error(data?.error ?? 'Cannot reach the server')
  }
  return data
}

export const createQuiz = (topic) => request('/quizzes', { topic })
export const submitQuiz = (quizId, answers) => request(`/quizzes/${quizId}/attempts`, { answers })
export const getHistory = () => request('/attempts')
export const getAttempt = (id) => request(`/attempts/${id}`)
