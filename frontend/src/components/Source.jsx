export default function Source({ title, url }) {
  if (!url) {
    return <p><em>No Wikipedia article was used. Check the facts yourself.</em></p>
  }
  return <p>Reference: <a href={url} target="_blank" rel="noreferrer">{title} (Wikipedia)</a></p>
}
