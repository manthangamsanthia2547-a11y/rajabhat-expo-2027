# 14th Regional Research Expo — developer handoff

## Deliverable

Responsive React frontend in Figma Make. The design-system specimen is available at `/#/design-system`; source tokens are in `src/index.css`. Responsive grids and patterns are implemented in `src/App.tsx`. This does not create a separate editable Figma Design file.

## Official content and integrations

- `src/expo-data.json` contains the public website snapshot from 18 December 2026. Public media from the expo site and the university crest are retained as optimized files in `public/media/source/`. The main architectural hero is a concept illustration, not a photo of the venue. All 18 official banners are also available in the carousel.
- The snapshot includes 34 schedule items, 3 exhibition schedule items, 15 conference topics (14 on the seminar page and topic 11 on the agenda), 17 published speaker profiles, 25 news posts, and 20 listed downloads. Exhibition project photographs, missing document dates, and unpublished metrics are not inferred. Speaker sessions are shown where a match exists in the official schedule. The source may list different speakers between the speaker page and agenda; verify discrepancies with the organizer before changing these records.
- Statistics and registration states are snapshots, not real-time. Event targets are displayed separately from published registration counts.
- Login, registration, certificate search/results, PDF download endpoints, and attendee/exhibitor surveys use the existing official endpoints. The preview does not collect credentials, write registrations, or store certificate results. Document opening behavior is controlled by the source server.
- TH / EN switches the interface and translated editorial copy. Original articles, source details, and biographies retain their supplied language when no English version was available.
- Hash routes are the preview navigation only. For launch, map the views to the existing PHP paths or apply the same UI to the existing templates; preserve original route names, query parameters, and server behavior. Confirm a supported data feed with the event team before implementing live statistics.
