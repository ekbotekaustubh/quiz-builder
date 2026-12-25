import { useState } from 'react'
import Source from './Source.jsx'

const LETTERS = ['A', 'B', 'C', 'D']

export default function Quiz({ quiz, busy, onSubmit }) {
  const [answers, setAnswers] = useState({}) // { questionId: letter }
  const complete = Object.keys(answers).length === quiz.questions.length

  function handleSubmit(event) {
    event.preventDefault()
    onSubmit(answers)
  }

  return (
    <form onSubmit={handleSubmit}>
      <h2>{quiz.topic}</h2>
      <Source title={quiz.source_title} url={quiz.source_url} />

      {quiz.questions.map((q, index) => (
        <fieldset key={q.id}>
          <legend>{index + 1}. {q.question}</legend>
          {q.options.map((option, i) => (
            <label key={LETTERS[i]}>
              <input
                type="radio"
                name={`q${q.id}`}
                checked={answers[q.id] === LETTERS[i]}
                onChange={() => setAnswers({ ...answers, [q.id]: LETTERS[i] })}
              />{' '}
              {LETTERS[i]}. {option}
            </label>
          ))}
        </fieldset>
      ))}

      <button disabled={busy || !complete}>Submit answers</button>
    </form>
  )
}
