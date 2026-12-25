# AI-Powered Knowledge Quiz Builder

Enter a topic, answer 5 multiple-choice questions, and see your score with explanations.

## Features
- 5 questions, 4 options (A-D), one marked correct answer
- Wikipedia text used as reference for the model
- Server-side scoring and an explanation for every question
- Saved attempts that can be reviewed later

## Setup
Requirements: PHP 8.4 (curl, pdo_mysql, mbstring), MariaDB 11.8, Node 22, a Gemini API key.

```bash
sudo mariadb -e "CREATE DATABASE quiz_app CHARACTER SET utf8mb4;
CREATE USER 'quiz_user'@'localhost' IDENTIFIED BY 'change_me';
GRANT ALL PRIVILEGES ON quiz_app.* TO 'quiz_user'@'localhost';"
sudo mariadb quiz_app < backend/database/schema.sql

cp backend/.env.example backend/.env   # then add your key and password
php -S localhost:8000 backend/public/index.php
```

In a second terminal:

```bash
cd frontend
npm install
npm run dev
```

Open the address Vite prints (usually http://localhost:5173).

## Architecture
```
React (Vite) -> PHP JSON API -> QuizService -+- WikipediaRetriever
                                             +- QuizGenerator -+- LlmClient -> GeminiClient
                                             |                 +- QuizValidator
                                             +- QuizRepository -> MariaDB
```

| Endpoint | Purpose |
|---|---|
| `POST /api/quizzes` | Create a quiz; answers are not returned |
| `POST /api/quizzes/{id}/attempts` | Score answers, return explanations |
| `GET /api/attempts` | Latest 50 attempts |
| `GET /api/attempts/{id}` | Review one attempt |

Tables: `quizzes`, `questions`, `attempts`, `attempt_answers`.

## Technical decisions
- **Plain PHP, no framework:** small scope, and every layer is visible. A larger product would benefit from a framework such as Laravel.
- **Layers:** HTTP, business rules, AI and SQL are separate classes. `LlmClient` is an interface, so the provider can be replaced.
- **Answers stay on the server** until the quiz is submitted.
- **Model output is untrusted:** a response schema plus a validator, with one retry for invalid output.
- **Failures:** temporary API errors are retried, then a fallback model is tried. If Wikipedia returns nothing, the quiz is still created and the UI says no article was used.
- **Shuffled options:** avoids a bias towards certain answer positions.
- **One AI call per quiz:** explanations are generated with the questions.
- **Security:** prepared statements, API key in `.env`, topic length limit, prompt tells the model to treat the topic as data.

## AI tools
- **Google Gemini** (`gemini-3.5-flash-lite`, fallback `gemini-3.8-flash`): has a free tier and supports a JSON response schema. Flash-Lite was chosen as primary after the larger Flash model returned "high demand" errors during development.
- **Claude** was used as a coding assistant.

## Limitations and next steps
- The validator checks structure, not facts or wording. Next: a second AI review pass and a set of test topics.
- Retrieval takes the top search result and its first 6,000 characters. Next: let the user pick the article, and select relevant sections.
- Wikipedia language is guessed from the script of the topic (Devanagari is treated as Hindi). Next: a language selector.
- No login or rate limiting, so history is shared.
- Generation is synchronous. Next: a background job and caching.
- No automated tests in the repository yet.
