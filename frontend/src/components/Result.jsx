import Source from './Source.jsx'

const LETTERS = ['A', 'B', 'C', 'D']

export default function Result({ result }) {
  return (
    <section>
      <h2>{result.topic}: {result.score}/{result.total} correct</h2>
      <Source title={result.source_title} url={result.source_url} />

      {result.questions.map((q, index) => (
        <fieldset key={q.id}>
          <legend>{index + 1}. {q.question}</legend>
          {q.options.map((option, i) => {
            const letter = LETTERS[i]
            const isCorrect = letter === q.correct_option
            const isPicked = letter === q.selected_option
            return (
              <div key={letter} className={isCorrect ? 'correct' : isPicked ? 'wrong' : ''}>
                {letter}. {option}
                {isPicked && ' (your answer)'}
                {isCorrect && ' ✓ correct answer'}
              </div>
            )
          })}
          <p><strong>{q.selected_option === q.correct_option ? 'Right.' : 'Not quite.'}</strong> {q.explanation}</p>
        </fieldset>
      ))}
    </section>
  )
}
