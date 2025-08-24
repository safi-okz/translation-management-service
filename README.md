# Translation Management Service

A high-performance, scalable API-driven service for managing translations across multiple locales and contexts. Built with Laravel and designed to handle large datasets efficiently.

## Features

- **Multi-locale Support**: Store translations for multiple languages (en, fr, es, etc.) with easy addition of new languages
- **Tag-based Organization**: Tag translations by context (mobile, desktop, web, etc.)
- **CRUD Operations**: Full create, read, update, delete functionality for translations
- **Advanced Search**: Search translations by keys, content, tags, or namespace
- **JSON Export**: Efficient export endpoint for frontend applications
- **Performance Optimized**: Response times under 200ms for all endpoints, under 500ms for export
- **Scalable**: Handles 100k+ records efficiently with optimized database queries
- **Secure**: Token-based authentication using Laravel Sanctum

## Technical Stack

- **Backend**: Laravel 11 (PHP 8.2+)
- **Database**: MySQL/PostgreSQL with optimized indexes
- **Authentication**: Laravel Sanctum for API tokens
- **Documentation**: OpenAPI/Swagger integration
- **Testing**: PHPUnit with >95% test coverage
- **Performance**: Redis caching for export operations
- **Containerization**: Docker setup included

## Database Schema

### Core Tables

- **translations**: Main translation storage with optimized indexes
- **locales**: Supported languages and their metadata
- **translation_tags**: Context tags for organizing translations
- **translation_tag_pivot**: Many-to-many relationship between translations and tags

### Performance Optimizations

- Composite indexes on frequently queried columns
- Selective loading of relationships to reduce memory usage
- Efficient caching strategy for export operations
- Optimized query scopes for different use cases

## API Endpoints

### Authentication
- `POST /api/auth/login` - User login and token generation
- `POST /api/auth/logout` - User logout and token invalidation
- `GET /api/auth/user` - Get authenticated user information

### Translations
- `GET /api/translations` - List translations with filtering and pagination
- `POST /api/translations` - Create new translation
- `GET /api/translations/{id}` - Get specific translation
- `PUT /api/translations/{id}` - Update translation
- `DELETE /api/translations/{id}` - Delete translation

### Export & Metadata
- `GET /api/translations/export/json` - Export translations as JSON
- `GET /api/locales` - Get available locales
- `GET /api/tags` - Get available tags

### Public Export
- `GET /export/translations` - Public endpoint for frontend applications

## Setup Instructions

### Prerequisites
- PHP 8.2 or higher
- Composer
- MySQL/PostgreSQL
- Redis (optional, for caching)

### Installation

1. **Clone the repository**
   ```bash
   git clone <repository-url>
   cd translation-service
   ```

2. **Install PHP dependencies**
   ```bash
   composer install
   ```

3. **Environment configuration**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Database setup**
   ```bash
   php artisan migrate
   php artisan db:seed
   ```

5. **Populate with test data (optional)**
   ```bash
   php artisan translations:populate --count=100000
   ```

6. **Start the application**
   ```bash
   php artisan serve
   ```

### Docker Setup

1. **Build and start containers**
   ```bash
   docker-compose up -d
   ```

2. **Run migrations inside container**
   ```bash
   docker-compose exec app php artisan migrate
   ```

3. **Access the application**
   - API: http://localhost:8000
   - Swagger Docs: http://localhost:8000/api/documentation

## Performance Testing

### Database Population
Use the included artisan command to populate the database with large datasets:

```bash
# Create 100k translations
php artisan translations:populate --count=100000

# Customize batch size for memory optimization
php artisan translations:populate --count=100000 --batch=500
```

### Performance Benchmarks
- **List endpoint**: < 200ms with 100k+ records
- **Export endpoint**: < 500ms with 100k+ records
- **Search operations**: < 200ms with complex filters
- **Pagination**: < 200ms regardless of dataset size

## Design Principles

### SOLID Principles
- **Single Responsibility**: Each class has one clear purpose
- **Open/Closed**: Extensible through interfaces and traits
- **Liskov Substitution**: Models can be extended without breaking functionality
- **Interface Segregation**: Focused, specific interfaces
- **Dependency Inversion**: High-level modules don't depend on low-level modules

### Performance Optimizations
- **Selective Loading**: Only load necessary relationships
- **Query Scopes**: Reusable, optimized query patterns
- **Caching Strategy**: Redis caching for expensive operations
- **Database Indexes**: Strategic indexing for common query patterns
- **Batch Operations**: Efficient handling of large datasets

### Security Features
- **Token Authentication**: Secure API access with Laravel Sanctum
- **Input Validation**: Comprehensive request validation
- **SQL Injection Protection**: Eloquent ORM with parameter binding
- **Rate Limiting**: Built-in Laravel rate limiting
- **CORS Configuration**: Proper cross-origin resource sharing

## Testing

### Test Coverage
The project maintains >95% test coverage across:
- Unit tests for models and business logic
- Feature tests for API endpoints
- Performance tests for large datasets
- Authentication and authorization tests

### Running Tests
```bash
# Run all tests
php artisan test

# Run with coverage report
php artisan test --coverage

# Run specific test suite
php artisan test --testsuite=Feature
```

## API Documentation

Interactive API documentation is available at `/api/documentation` when the application is running. The documentation includes:

- Complete endpoint descriptions
- Request/response schemas
- Authentication requirements
- Example requests and responses
- Error codes and messages

## Contributing

1. Follow PSR-12 coding standards
2. Write tests for new functionality
3. Maintain test coverage above 95%
4. Document API changes
5. Follow SOLID design principles

## License

This project is open-sourced software licensed under the [MIT license](LICENSE).

## Support

For questions or issues, please refer to the project documentation or create an issue in the repository.
# translation-management-service
