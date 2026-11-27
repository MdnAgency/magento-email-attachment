<?php
/**
 * MixedMimeMessage
 *
 * @copyright Copyright © 2026 Maison du Net. All rights reserved.
 */

declare(strict_types=1);

namespace Maisondunet\EmailAttachment\Model\Email;

use Magento\Framework\Mail\MimeInterface;
use Magento\Framework\Mail\MimeMessage;
use Magento\Framework\Mail\MimePartInterface;
use Symfony\Component\Mime\Header\Headers;
use Symfony\Component\Mime\Message;
use Symfony\Component\Mime\Part\AbstractMultipartPart;
use Symfony\Component\Mime\Part\Multipart\MixedPart;

/**
 * A message body with attachments: multipart/mixed of the template part, then the attachment parts.
 *
 * Magento 2.4.8+ builds mails with Symfony Mime, and its MimeMessage keeps the first text part only,
 * so the attachments would be dropped.
 */
class MixedMimeMessage extends MimeMessage
{
    private Message $message;

    /**
     * @param MimePartInterface[] $parts the template part first, then the attachments
     * @SuppressWarnings(PHPMD.MissingParentCall)
     */
    public function __construct(array $parts)
    {
        // Own empty headers: EmailMessage adds the subject and the addresses to them,
        // so they must not be the headers of one of the parts.
        $this->message = new Message(
            new Headers(),
            new MixedPart(...array_map(static fn (MimePartInterface $part) => $part->getMimePart(), $parts))
        );
    }

    /**
     * @inheritDoc
     */
    public function getParts(): array
    {
        $body = $this->message->getBody();
        return $body instanceof AbstractMultipartPart ? $body->getParts() : [$body];
    }

    /**
     * @inheritDoc
     */
    public function isMultiPart(): bool
    {
        return count($this->getParts()) > 1;
    }

    /**
     * @inheritDoc
     */
    public function getMessage(string $endOfLine = MimeInterface::LINE_END): string
    {
        return str_replace("\r\n", $endOfLine, $this->message->toString());
    }

    /**
     * @inheritDoc
     */
    public function getMimeMessage(): Message
    {
        return $this->message;
    }
}
