const { verify, json, supabase } = require("./_auth");
module.exports = async (req, res) => {
  if (req.method !== "DELETE") return json(res, 405, { error: "Method not allowed." });
  if (!verify(req)) return json(res, 401, { error: "Please sign in again." });
  const id = req.body && req.body.id;
  if (!Number.isInteger(Number(id)) || Number(id) < 1) return json(res, 400, { error: "A valid booking ID is required." });
  try {
    const rows = await supabase("bookings?id=eq." + encodeURIComponent(id) + "&select=id", {
      method: "DELETE", headers: { Prefer: "return=representation" }
    });
    if (!rows || !rows.length) return json(res, 404, { error: "Booking not found." });
    return json(res, 200, { ok: true });
  } catch (error) {
    return json(res, 500, { error: error.message || "Could not delete booking." });
  }
};