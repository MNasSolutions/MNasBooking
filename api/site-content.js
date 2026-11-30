const { json, supabase } = require("../lib/admin-auth");
const defaults = require("../site_data.json").content || {};
module.exports = async (req, res) => {
  if (req.method !== "GET") return json(res, 405, { error: "Method not allowed." });
  try {
    const [rows, services] = await Promise.all([
      supabase("site_content?select=content_key,content_value"),
      supabase("site_services?select=id,name,icon,description,features,in_booking&order=id.asc")
    ]);
    const content = { ...defaults };
    for (const row of rows || []) content[row.content_key] = row.content_value ?? "";
    return json(res, 200, { content, services: services || [] });
  } catch (error) {
    return json(res, 500, { error: "Website content is temporarily unavailable." });
  }
};