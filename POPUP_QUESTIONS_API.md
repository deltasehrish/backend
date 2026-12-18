# Popup Questions API

Returns the questions to show in a popup when the customer opens the app. Every question is
answered with two buttons, **Yes** and **No**, and one of them is marked as correct. After the
customer picks, the popup shows them whether they were right.

The popup always ends on the same fixed question: **"Are you ready for AI trading?"**

| | |
|---|---|
| Endpoint | `GET {APP_URL}/api/popup-questions` |
| Auth | None. It works before the customer signs in, so no `Authorization` header is needed. |
| Request body | None |
| Response | JSON, `200 OK` |

---

## Response

```json
{
  "data": [
    {
      "id": 1,
      "question": "Is AI trading available 24 hours a day?",
      "answers": ["Yes", "No"],
      "correct_answer": "Yes",
      "sort_order": 1,
      "is_fixed": false
    },
    {
      "id": 2,
      "question": "Can a withdrawal be made while a trading run is open?",
      "answers": ["Yes", "No"],
      "correct_answer": "No",
      "sort_order": 2,
      "is_fixed": false
    },
    {
      "id": null,
      "question": "Are you ready for AI trading?",
      "answers": ["Yes", "No"],
      "correct_answer": "Yes",
      "sort_order": null,
      "is_fixed": true
    }
  ]
}
```

### Fields

| Field | Type | Notes |
|---|---|---|
| `id` | integer \| null | Unique ID of a question the admin wrote. `null` for the fixed last question, which isn't stored in the database. |
| `question` | string | Up to 255 characters. |
| `answers` | string[] | The buttons to show under the question. Always `["Yes", "No"]`, in that order. |
| `correct_answer` | string | The right answer. Always exactly `"Yes"` or `"No"`, one of the values in `answers`. |
| `sort_order` | integer \| null | Display position of an admin question. `null` for the fixed last question. The list already comes sorted. |
| `is_fixed` | boolean | `true` only for the fixed last question, "Are you ready for AI trading?". `false` for every question the admin wrote. |

### Rules the backend already applies

- **The last question is always "Are you ready for AI trading?"** Its correct answer is `"Yes"`. Admins can't edit, hide, reorder or delete it.
- **The list is never empty.** With no admin questions published, `data` holds only the fixed question.
- **Only visible questions are returned.** Questions the admin has hidden never appear.
- **Already in display order.** Admin questions are sorted by `sort_order` (lowest first), then by `id`, with the fixed question after them. Render the list as given.
- **No pagination.** Every question comes back in one response.
- **The customer's choice isn't saved.** There is no endpoint to send it to. Checking the answer happens entirely in the frontend.

---

## How the frontend should use it

1. Call `GET /api/popup-questions` when the app loads.
2. Open the popup on the first question. There is always at least one.
3. Show the question with one button per entry in `answers`. Don't show `correct_answer` yet.
4. When the customer taps a button, compare their pick with `correct_answer`:
   - if they match, show it as correct (for example, the chosen button turns green with "Correct!")
   - if they don't, mark their pick as wrong and highlight the right answer
5. Disable both buttons once one is tapped, so the customer can't change their pick.
6. Show a **Next** button to move to the next question. After the last one, which is always "Are you ready for AI trading?", close the popup.
7. If the request fails, don't show the popup. It must never block the app.

Compare the strings exactly (`picked === correct_answer`). Both always use the same spelling, `"Yes"` or `"No"`.

Don't use `id` as a React `key`, because the fixed question's `id` is `null`. Use the position in the list, or `question`.

### Example (React)

```jsx
import { useEffect, useState } from "react";

const API_URL = import.meta.env.VITE_API_URL; // e.g. http://localhost/api

export function PopupQuestions() {
  const [questions, setQuestions] = useState([]);
  const [index, setIndex] = useState(0);
  const [picked, setPicked] = useState(null);

  useEffect(() => {
    fetch(`${API_URL}/popup-questions`, { headers: { Accept: "application/json" } })
      .then((res) => (res.ok ? res.json() : { data: [] }))
      .then(({ data }) => setQuestions(data))
      .catch(() => setQuestions([]));
  }, []);

  const current = questions[index];
  if (!current) return null; // request failed, or every question done

  const isCorrect = picked === current.correct_answer;
  const isLast = index + 1 === questions.length;

  const next = () => {
    setPicked(null);
    setIndex(index + 1);
  };

  return (
    <div className="popup">
      <h3>{current.question}</h3>

      {current.answers.map((answer) => {
        let state = "";
        if (picked !== null && answer === current.correct_answer) state = "correct";
        else if (answer === picked) state = "wrong";

        return (
          <button
            key={answer}
            className={state}
            disabled={picked !== null}
            onClick={() => setPicked(answer)}
          >
            {answer}
          </button>
        );
      })}

      {picked !== null && (
        <>
          <p>
            {isCorrect
              ? "Correct!"
              : `Wrong. The right answer is ${current.correct_answer}.`}
          </p>
          <button onClick={next}>{isLast ? "Close" : "Next"}</button>
        </>
      )}
    </div>
  );
}
```
