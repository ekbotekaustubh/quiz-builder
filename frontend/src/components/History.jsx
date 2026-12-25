export default function History({ attempts, onOpen }) {
  if (attempts.length === 0) {
    return <p>No attempts yet.</p>
  }
  return (
    <ul>
      {attempts.map((a) => (
        <li key={a.id}>
          {a.topic}: {a.score}/5 <button onClick={() => onOpen(a.id)}>Review</button>
        </li>
      ))}
    </ul>
  )
}
