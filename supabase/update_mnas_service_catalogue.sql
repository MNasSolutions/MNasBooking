-- M Nas Solutions: replace the old service catalogue with the four updated service categories.
-- Run in Supabase SQL Editor. Existing service IDs 1-4 are updated; extra old rows are removed.
BEGIN;

UPDATE public.site_services SET
  name = 'Software Development & Technology Education',
  icon = 'fas fa-code',
  description = 'We build practical digital solutions and help learners develop technology skills through guided online classes and hands-on training.',
  features = 'Website and web application development|Software, simulations and digital solutions|Online technology classes and practical tutorials',
  in_booking = TRUE
WHERE id = 1;

UPDATE public.site_services SET
  name = 'Rechargeable Lights & Power Solutions',
  icon = 'fas fa-lightbulb',
  description = 'Reliable rechargeable lighting and portable power products designed for homes, offices, shops and everyday use.',
  features = 'M Nas Solutions rechargeable lights|Power banks and portable charging solutions|Product assembly, testing and support',
  in_booking = TRUE
WHERE id = 2;

UPDATE public.site_services SET
  name = 'Robotics & Hardware Engineering',
  icon = 'fas fa-robot',
  description = 'Hardware innovation, electronics projects and robotics solutions that bring ideas into working physical products.',
  features = 'Robotic cars and robotics projects|Electronics and hardware prototyping|Open-source hardware development and demonstrations',
  in_booking = TRUE
WHERE id = 3;

UPDATE public.site_services SET
  name = 'Graphic Design & Digital Media',
  icon = 'fas fa-photo-video',
  description = 'Creative visual and motion content for brands, businesses, educators and digital platforms.',
  features = 'Graphic design and branding materials|3D modeling and 3D animation|Video editing and promotional content',
  in_booking = TRUE
WHERE id = 4;

DELETE FROM public.site_services WHERE id > 4;

COMMIT;
