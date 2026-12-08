# Changelog

All notable changes to `mltstephane/laravel-buffer` will be documented in this file.

## 0.0.2 - 2026-12-08

- Fix: a query without variables (`account()->get()`) sent `"variables": []`, which the Buffer API refuses with a 400. Variables are now always sent as a JSON object.

## 1.1.0 - 2026-08-06

- New `Buffer::publications()` resource for multi-channel publishing.
- Local aggregate model `BufferPublication` (`buffer_publications` migration, ULID, `PublicationStatus` enum with a `partial` state) with one child `BufferPost` per target channel (`publication_id` + `text_override` columns added to `buffer_posts`).
- Two-phase lifecycle: `create()` stores a local draft without any API call, `publish()` fans one `createPost` out per channel with per-channel failure isolation, `edit()` refreshes a draft (shared text propagates only to children without a per-channel override) and `cancel()` deletes pushed posts remotely and cancels the rest.
- `PublicationPublishResult` / `ChannelPublishResult` DTOs carry per-channel outcomes (`post` or `error`) of a publish/cancel.
- `PublicationResource::create()/publish()/edit()/cancel()` guard against double-push and edit-after-push (`InvalidArgumentException`).

## 1.0.0 - 2026-08-05

- Initial release.
- Low-level GraphQL client for the Buffer API v2 (`BufferClient::query()` / `BufferClient::mutate()`).
- Typed resources: `Buffer::account()`, `Buffer::channels()`, `Buffer::posts()`, `Buffer::graphql()`.
- Readonly DTOs: `Account`, `Organization`, `Channel`, `Post`, `PageInfo`, `PostsPage`.
- Share modes, scheduling types and local post statuses as backed enums.
- Dedicated exceptions: `AuthenticationException` (401), `RateLimitExceededException` (429 with `Retry-After`), `ApiException`, `GraphQLException`, `BufferNetworkException` (transport failures).
- Relay-style pagination for `posts()->list()` with filters and sort.
- Optional local persistence: `buffer_posts` migration, `BufferPost` model (ULID, enum casts, scopes) and one-way sync helpers (`createFrom`, `updateFrom`, `deleteFrom`).
- `buffer:install` command to publish the config and migrations.
- Automatic retry with `Retry-After` awareness (configurable).
- Optional local persistence: `BufferPost` model (ULID), factory and migration, with one-way sync helpers (`createFrom`, `updateFrom`, `deleteFrom`).
- `buffer:install` artisan command to publish configuration and migrations.
