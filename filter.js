let moderationRegex = null;

function normalizeModerationText(text) {
  return text
    .normalize("NFKC")
    .toLocaleLowerCase("ar")
    .replace(/\u0640/gu, "")
    .replace(/[\u064B-\u065F\u0670\u06D6-\u06ED]/gu, "")
    .replace(/\s+/gu, " ")
    .trim();
}

function escapeRegExp(value) {
  return value.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
}

function buildModerationRegex(phrases) {
  const normalized = [...new Set(
    phrases.map((phrase) => normalizeModerationText(String(phrase))).filter(Boolean)
  )].sort((left, right) => right.length - left.length);

  if (normalized.length === 0) {
    return null;
  }

  const alternatives = normalized.map(escapeRegExp).join("|");
  return new RegExp(`(^|[^\\p{L}\\p{N}_])(?:${alternatives})(?=$|[^\\p{L}\\p{N}_])`, "iu");
}

function containsBlockedPhrase(text) {
  return moderationRegex !== null && moderationRegex.test(normalizeModerationText(text));
}

function updateWarning(warningBox, shouldWarn) {
  warningBox.hidden = !shouldWarn;
  warningBox.textContent = shouldWarn
    ? "تنبيه: قد يحتوي النص على عبارة غير ملائمة. سيجري الخادم التحقق النهائي."
    : "";
}

async function loadModerationRules() {
  try {
    const response = await fetch("get_phrase.php", {
      method: "GET",
      credentials: "same-origin",
      headers: { Accept: "application/json" },
    });
    if (!response.ok) {
      return;
    }

    const payload = await response.json();
    if (payload.status === "success" && Array.isArray(payload.data)) {
      moderationRegex = buildModerationRegex(payload.data);
    }
  } catch (_) {
    // The server remains authoritative when the advisory client check is unavailable.
  }
}

document.addEventListener("DOMContentLoaded", () => {
  const form = document.getElementById("articleForm");
  const title = document.getElementById("title");
  const content = document.getElementById("content");
  const titleWarning = document.getElementById("titleWarningBox");
  const contentWarning = document.getElementById("contentWarningBox");

  if (!form || !title || !content || !titleWarning || !contentWarning) {
    return;
  }

  title.addEventListener("input", () => updateWarning(titleWarning, containsBlockedPhrase(title.value)));
  content.addEventListener("input", () => updateWarning(contentWarning, containsBlockedPhrase(content.value)));
  form.addEventListener("submit", (event) => {
    if (containsBlockedPhrase(title.value) || containsBlockedPhrase(content.value)) {
      event.preventDefault();
      window.alert("يرجى تعديل النص قبل الإرسال.");
    }
  });

  loadModerationRules();
});
