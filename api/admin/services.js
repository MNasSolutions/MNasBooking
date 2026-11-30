const { verify, json, supabase } = require("./_auth");
module.exports = async (req, res) => {
  if (!verify(req)) return json(res, 401, { error: "Please sign in again." });
  try {
    if (req.method === "GET") {
      let services = await supabase("site_services?select=id,name,icon,description,features,in_booking&order=id.asc");
      if (!services || !services.length) {
        const seed = require("../../site_data.json").services || [];
        if (seed.length) {
          await supabase("site_services?select=id,name,icon,description,features,in_booking", {
            method: "POST",
            headers: { Prefer: "return=representation" },
            body: JSON.stringify(seed.map(item => ({
              name: item.name,
              icon: item.icon || "fas fa-microchip",
              description: item.description || "",
              features: Array.isArray(item.features) ? item.features.join("|") : String(item.features || ""),
              in_booking: Boolean(Number(item.in_booking))
            })))
          });
          services = await supabase("site_services?select=id,name,icon,description,features,in_booking&order=id.asc");
        }
      }
      return json(res, 200, { services: services || [] });
    }
    if (req.method === "POST" || req.method === "PATCH") {
      const v = req.body || {}, editing = req.method === "PATCH";
      if ((editing && !Number.isInteger(Number(v.id))) || !String(v.name || "").trim() || !String(v.description || "").trim()) {
        return json(res, 400, { error: "Valid service name and description are required." });
      }
      const payload = {
        name: String(v.name).trim(),
        icon: String(v.icon || "fas fa-microchip").trim(),
        description: String(v.description).trim(),
        features: Array.isArray(v.features) ? v.features.join("|") : String(v.features || ""),
        in_booking: Boolean(v.in_booking)
      };
      const path = "site_services" + (editing ? "?id=eq." + encodeURIComponent(v.id) + "&select=id,name,icon,description,features,in_booking" : "?select=id,name,icon,description,features,in_booking");
      const rows = await supabase(path, {
        method: editing ? "PATCH" : "POST",
        headers: { Prefer: "return=representation" },
        body: JSON.stringify(payload)
      });
      if (editing && (!rows || !rows.length)) return json(res, 404, { error: "Service not found." });
      return json(res, editing ? 200 : 201, { ok: true, service: rows && rows[0] });
    }
    if (req.method === "DELETE") {
      const id = req.body && req.body.id;
      if (!Number.isInteger(Number(id))) return json(res, 400, { error: "A valid service ID is required." });
      await supabase("site_services?id=eq." + encodeURIComponent(id), { method: "DELETE" });
      return json(res, 200, { ok: true });
    }
    return json(res, 405, { error: "Method not allowed." });
  } catch (error) {
    return json(res, 500, { error: error.message || "Could not manage services." });
  }
};