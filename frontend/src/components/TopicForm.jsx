import { useState } from 'react'

export default function TopicForm({ busy, onSubmit }) {
  const [topic, setTopic] = useState('')

  function handleSubmit(event) {
    event.preventDefault()
    onSubmit(topic.trim())
  }

  return (
    <form onSubmit={handleSubmit}>
      <p>
        <label htmlFor="topic">Topic</label>
        <input
          id="topic"
          value={topic}
          onChange={(e) => setTopic(e.target.value)}
          placeholder="e.g. Photosynthesis"
          maxLength={100}
        />{' '}
        <button disabled={busy || topic.trim().length < 2}>Generate quiz</button>
      </p>
    </form>
  )
}
