const crypto = require("crypto");

function secret() {
  return process.env.ADMIN_SESSION_SECRET || "";
}
function sign(value) {
  return crypto.createHmac("sha256", secret()).update(value).digest("base64url");
}
function cookieValue(req) {
  const raw = req.headers.cookie || "";
  const match = raw.match(/(?:^|;\\s*)mnas_admin=([^;]+)/);
  return match ? decodeURIComponent(match[1]) : "";
}
function issueCookie(email) {
  const payload = Buffer.from(JSON.stringify({ email, exp: Date.now() + 12 * 60 * 60 * 1000 })).toString("base64url");
  return payload + "." + sign(payload);
}
function verify(req) {
  if (!secret()) return null;
  const token = cookieValue(req);
  const parts = token.split(".");
  if (parts.length !== 2) return null;
  const expected = sign(parts[0]);
  const a = Buffer.from(parts[1]);
  const b = Buffer.from(expected);
  if (a.length !== b.length || !crypto.timingSafeEqual(a, b)) return null;
  try {
    const data = JSON.parse(Buffer.from(parts[0], "base64url").toString("utf8"));
    if (!data.email || data.exp < Date.now()) return null;
    return data;
  } catch { return null; }
}
function setCookie(res, token) {
  res.setHeader("Set-Cookie", "mnas_admin=" + encodeURIComponent(token) + "; Path=/; HttpOnly; Secure; SameSite=Strict; Max-Age=43200");
}
function clearCookie(res) {
  res.setHeader("Set-Cookie", "mnas_admin=; Path=/; HttpOnly; Secure; SameSite=Strict; Max-Age=0");
}
function json(res, status, data) {
  res.statusCode = status;
  res.setHeader("Content-Type", "application/json; charset=utf-8");
  res.setHeader("Cache-Control", "no-store");
  res.end(JSON.stringify(data));
}
async function supabase(path, options = {}) {
  const url = process.env.SUPABASE_URL;
  const key = process.env.SUPABASE_SERVICE_ROLE_KEY;
  if (!url || !key) throw new Error("Supabase environment variables are missing in Vercel.");
  const response = await fetch(url.replace(/\\/$/, "") + "/rest/v1/" + path, {
    ...options,
    headers: {
      apikey: key,
      Authorization: "Bearer " + key,
      "Content-Type": "application/json",
      ...(options.headers || {})
    }
  });
  const body = await response.text();
  if (!response.ok) throw new Error("Supabase request failed (" + response.status + "): " + body.slice(0, 300));
  return body ? JSON.parse(body) : null;
}
module.exports = { issueCookie, setCookie, clearCookie, verify, json, supabase };