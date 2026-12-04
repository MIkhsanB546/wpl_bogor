import 'package:dio/dio.dart';

class ApiException implements Exception {
  ApiException(
    this.message, {
    this.statusCode,
    this.errors = const <String, List<String>>{},
  });

  final String message;
  final int? statusCode;
  final Map<String, List<String>> errors;

  bool get isUnauthorized => statusCode == 401;

  String? get firstError {
    for (final values in errors.values) {
      if (values.isNotEmpty) {
        return values.first;
      }
    }

    return null;
  }

  factory ApiException.fromDio(DioException error) {
    final response = error.response;

    if (response != null) {
      final data = response.data;

      if (data is Map) {
        final message = data['message']?.toString() ?? 'Terjadi kesalahan.';
        final rawErrors = data['errors'];
        final errors = <String, List<String>>{};

        if (rawErrors is Map) {
          rawErrors.forEach((key, value) {
            if (value is List) {
              errors[key.toString()] = value.map((item) => item.toString()).toList();
            } else {
              errors[key.toString()] = <String>[value.toString()];
            }
          });
        }

        return ApiException(
          message,
          statusCode: response.statusCode,
          errors: errors,
        );
      }

      return ApiException(
        'Terjadi kesalahan pada server.',
        statusCode: response.statusCode,
      );
    }

    if (error.type == DioExceptionType.connectionTimeout ||
        error.type == DioExceptionType.receiveTimeout ||
        error.type == DioExceptionType.sendTimeout) {
      return ApiException('Koneksi ke server habis. Silakan coba lagi.');
    }

    return ApiException(
      'Tidak dapat terhubung ke server. Periksa koneksi internet dan alamat API.',
    );
  }

  @override
  String toString() => message;
}
