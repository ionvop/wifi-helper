import 'package:flutter/material.dart';

import '../controllers/wifi_session_controller.dart';

class StatusBanner extends StatelessWidget {
  const StatusBanner({
    super.key,
    required this.kind,
    required this.message,
    required this.onRetry,
  });

  final StatusBannerKind kind;
  final String message;
  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) {
    if (kind == StatusBannerKind.none || message.isEmpty) {
      return const SizedBox.shrink();
    }

    final colors = Theme.of(context).colorScheme;
    final (Color background, Color foreground, IconData icon) = switch (kind) {
      StatusBannerKind.loading => (
          colors.surfaceContainerHighest,
          colors.onSurface,
          Icons.hourglass_empty
        ),
      StatusBannerKind.success => (
          colors.primaryContainer,
          colors.onPrimaryContainer,
          Icons.check_circle_outline
        ),
      StatusBannerKind.info => (
          colors.secondaryContainer,
          colors.onSecondaryContainer,
          Icons.info_outline
        ),
      StatusBannerKind.error => (
          colors.errorContainer,
          colors.onErrorContainer,
          Icons.error_outline
        ),
      StatusBannerKind.none => (colors.surface, colors.onSurface, Icons.info),
    };

    return Card(
      color: background,
      child: Padding(
        padding: const EdgeInsets.all(12),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Icon(icon, color: foreground),
            const SizedBox(width: 12),
            Expanded(
              child: Text(message, style: TextStyle(color: foreground)),
            ),
            if (kind == StatusBannerKind.error) ...[
              const SizedBox(width: 8),
              TextButton(
                onPressed: onRetry,
                child: Text('Try again', style: TextStyle(color: foreground)),
              ),
            ],
          ],
        ),
      ),
    );
  }
}
