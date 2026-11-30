const { verify, json, supabase } = require("./_auth");
const defaults = require("../../site_data.json").content || {};

module.exports = async (req, res) => {
  if (!verify(req)) return json(res, 401, { error: "Please sign in again." });
  try {
    if (req.method === "GET") {
      const rows = await supabase("site_content?select=content_key,content_value");
      const content = { ...defaults };
      for (const row of rows || []) content[row.content_key] = row.content_value ?? "";
      return json(res, 200, { content });
    }
    if (req.method === "PUT") {
      const content = req.body && req.body.content;
      if (!content || typeof content !== "object" || Array.isArray(content)) return json(res, 400, { error: "Content must be an object." });
      const rows = Object.entries(content)
        .filter(([key, value]) => /^[a-zA-Z0-9_]{1,100}$/.test(key) && typeof value === "string")
        .map(([content_key, content_value]) => ({ content_key, content_value }));
      if (!rows.length) return json(res, 400, { error: "No valid website fields were provided." });
      await supabase("site_content?on_conflict=content_key", { method: "POST", headers: { Prefer: "resolution=merge-duplicates,return=minimal" }, body: JSON.stringify(rows) });
      return json(res, 200, { ok: true, saved: rows.length });
    }
    return json(res, 405, { error: "Method not allowed." });
  } catch (error) { return json(res, 500, { error: error.message || "Could not access website content." }); }
};